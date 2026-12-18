<?php

namespace App\Modulos\Aereo\Servicios;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\ClienteFacturacion;
use App\Modulos\Aereo\Modelos\CobroAereo;
use App\Modulos\Aereo\Modelos\LiquidacionAerea;
use App\Modulos\Aereo\Modelos\NotaCreditoAerea;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Facades\DB;

/*
 * REGLAS DE LA LIQUIDACION AEREA. El QUE de la referencia: una liquidacion por cliente y vuelo, con los cargos pendientes de ese cliente en
 * ese vuelo; total = subtotal + impuesto + ajuste; al emitirla los cargos pasan a facturado. Lo que se corrige (defectos de la referencia):
 *  - #11 la fecha de emision queda fija (trigger) y la fecha comercial es otra cosa;
 *  - #7 al anular, o los cargos vuelven a pendiente (y se liquidan de nuevo: la nueva queda como reemplazo) o se descartan con motivo;
 *    una anulada sin reemplazo queda visible en el tablero;
 *  - #1 cobranza: cobros por liquidacion; cobrada cuando lo cobrado cubre el total menos las notas de credito vigentes;
 *  - #5 un cargo no puede estar en dos liquidaciones (`liquidacion_id`).
 * La factura legal con una entidad fiscal queda para la integracion: esta liquidacion es su insumo.
 */
class ServicioLiquidacionAerea
{
    /** Cargos pendientes, activos y sin liquidacion de un cliente en un vuelo. */
    public function cargosLiquidables(int $clienteId, int $vueloId)
    {
        return Cargo::withoutGlobalScopes()->where('cliente_id', $clienteId)->where('vuelo_id', $vueloId)->where('es_activo', 1)->whereNull('liquidacion_id')
            ->whereHas('estado', fn ($e) => $e->where('codigo', 'pendiente'))->get();
    }

    /** Arma el borrador con los cargos pendientes del cliente en el vuelo; si hay una anulada sin reemplazo del mismo par, esta la reemplaza. */
    public function generar(int $clienteId, int $vueloId, array $o = []): LiquidacionAerea
    {
        $cargos = $this->cargosLiquidables($clienteId, $vueloId);
        if ($cargos->isEmpty()) {
            throw new OperacionNoPermitida('No hay cargos pendientes de liquidar para ese cliente en ese vuelo.');
        }
        $fact = ClienteFacturacion::where('cliente_id', $clienteId)->first();
        $vuelo = Vuelo::withoutGlobalScopes()->with('aerolinea')->find($vueloId);
        $fecha = $o['fecha_comercial'] ?? now()->toDateString();
        $dias = $o['plazo_dias'] ?? $fact?->condicion_pago_dias;
        $subtotal = round((float) $cargos->sum('monto'), 4);
        $impuesto = round((float) ($o['impuesto'] ?? 0), 4);
        $ajuste = round((float) ($o['ajuste_monto'] ?? 0), 4);
        $sinReemplazo = LiquidacionAerea::withoutGlobalScopes()->where('cliente_id', $clienteId)->where('vuelo_id', $vueloId)->whereHas('estado', fn ($e) => $e->where('codigo', 'anulada'))
            ->whereDoesntHave('reemplazos')->orderByDesc('id')->first();

        return DB::transaction(function () use ($cargos, $clienteId, $vueloId, $fact, $vuelo, $fecha, $dias, $subtotal, $impuesto, $ajuste, $o, $sinReemplazo) {
            $liq = LiquidacionAerea::create(['cliente_id' => $clienteId, 'vuelo_id' => $vueloId, 'vuelo_numero' => $vuelo?->numero_vuelo, 'aerolinea' => $vuelo?->aerolinea?->nombre,
                'facturar_a_nombre' => $fact?->razon_social, 'facturar_a_direccion' => $fact?->direccion_facturacion, 'cuenta_numero' => $fact?->numero_cuenta,
                'referencia' => trim(($vuelo?->aerolinea?->nombre ?? '') . ' ' . ($vuelo?->numero_vuelo ?? '')) ?: null, 'subtotal' => $subtotal, 'impuesto' => $impuesto, 'ajuste_monto' => $ajuste,
                'ajuste_nota' => $o['ajuste_nota'] ?? null, 'total' => round($subtotal + $impuesto + $ajuste, 4), 'fecha_comercial' => $fecha, 'plazo_etiqueta' => $fact?->condicion_pago_texto,
                'vence_el' => $dias !== null ? \Carbon\Carbon::parse($fecha)->addDays((int) $dias)->toDateString() : null, 'nota' => $o['nota'] ?? null, 'reemplaza_a_id' => $sinReemplazo?->id,
                'estado_id' => Estado::idDe('aereo_liquidacion', 'borrador')]);
            $cargos->each(fn (Cargo $c) => $c->update(['liquidacion_id' => $liq->id]));

            return $liq;
        });
    }

    /** Emite el borrador: numero de la serie, fecha de emision fija y cargos a facturado. Revalida que los cargos sigan pendientes. */
    public function emitir(LiquidacionAerea $liq): void
    {
        if (! $liq->estaEn('borrador')) {
            throw new OperacionNoPermitida('Solo un borrador se puede emitir.');
        }
        DB::transaction(function () use ($liq) {
            $cargos = $liq->cargos()->get();
            if ($cargos->isEmpty() || $cargos->contains(fn (Cargo $c) => ! $c->estaEn('pendiente'))) {
                throw new OperacionNoPermitida('Algún cargo del borrador ya no está pendiente: anule el borrador y genérelo de nuevo.');
            }
            $liq->update(['numero' => Numeracion::tomar('aereo_liquidacion'), 'emitida_en' => now()]);
            $cargos->each->cambiarEstado('facturado');
            $liq->cambiarEstado('emitida');
        });
    }

    /**
     * Anula una liquidacion con motivo. Destino de los cargos: "pendiente" (se vuelven a liquidar; la nueva liquidacion queda como reemplazo) o
     * "descartar" (se descartan con el mismo motivo). Una cobrada o con cobros vigentes no se anula: primero se anulan los cobros o se emite una nota de credito.
     */
    public function anular(LiquidacionAerea $liq, string $motivo, string $destino = 'pendiente'): void
    {
        if ($liq->estaEn('cobrada') || $liq->cobrado() > 0) {
            throw new OperacionNoPermitida('La liquidación tiene cobros vigentes: anule primero los cobros o emita una nota de crédito.');
        }
        DB::transaction(function () use ($liq, $motivo, $destino) {
            foreach ($liq->cargos()->get() as $c) {
                $c->estaEn('facturado') && $c->cambiarEstado('pendiente', $motivo);
                $destino === 'descartar' && $c->estaEn('pendiente') && $c->update(['es_activo' => null, 'motivo_descarte' => $motivo]) && $c->cambiarEstado('descartado', $motivo);
                $destino !== 'descartar' && $c->update(['liquidacion_id' => null]);
            }
            $liq->update(['motivo_anulacion' => $motivo]);
            $liq->cambiarEstado('anulada', $motivo);
        });
    }

    /** Importe que falta cobrar: total menos notas de credito vigentes menos cobros vigentes. */
    public function saldo(LiquidacionAerea $liq): float
    {
        $notas = (float) $liq->notasCredito()->whereHas('estado', fn ($e) => $e->where('codigo', 'emitida'))->sum('monto');

        return round((float) $liq->total - $notas - $liq->cobrado(), 4);
    }

    /** Registra un cobro de una liquidacion emitida; si cubre el saldo pasa a cobrada. */
    public function cobrar(LiquidacionAerea $liq, float $monto, string $medio, ?string $referencia, ?string $fecha = null): CobroAereo
    {
        if (! $liq->estaEn('emitida')) {
            throw new OperacionNoPermitida('Solo una liquidación emitida admite cobros.');
        }
        if ($monto <= 0 || $monto > $this->saldo($liq) + 0.00005) {
            throw new OperacionNoPermitida('El cobro debe ser mayor a cero y no superar el saldo (' . number_format($this->saldo($liq), 2, ',', '.') . ').');
        }

        return DB::transaction(function () use ($liq, $monto, $medio, $referencia, $fecha) {
            $c = CobroAereo::create(['liquidacion_id' => $liq->id, 'fecha' => $fecha ?: now()->toDateString(), 'monto' => $monto, 'medio' => $medio, 'referencia' => $referencia, 'estado_id' => Estado::idDe('aereo_cobro', 'vigente')]);
            if ($this->saldo($liq) <= 0.00005) {
                $liq->update(['cobrada_en' => now()]);
                $liq->cambiarEstado('cobrada');
            }

            return $c;
        });
    }

    /** Anula un cobro con motivo; si la liquidacion estaba cobrada vuelve a emitida. */
    public function anularCobro(CobroAereo $cobro, string $motivo): void
    {
        DB::transaction(function () use ($cobro, $motivo) {
            $cobro->update(['motivo_anulacion' => $motivo]);
            $cobro->cambiarEstado('anulado', $motivo);
            $liq = $cobro->liquidacion;
            if ($liq->estaEn('cobrada')) {
                $liq->update(['cobrada_en' => null]);
                $liq->cambiarEstado('emitida', $motivo);
            }
        });
    }

    /** Emite una nota de credito contra una liquidacion emitida o cobrada; no puede superar lo que queda del total. */
    public function notaCredito(LiquidacionAerea $liq, float $monto, string $motivo, ?string $tipo = null): NotaCreditoAerea
    {
        if ($liq->estaEn('borrador') || $liq->estaEn('anulada')) {
            throw new OperacionNoPermitida('Solo una liquidación emitida o cobrada admite nota de crédito.');
        }
        $notas = (float) $liq->notasCredito()->whereHas('estado', fn ($e) => $e->where('codigo', 'emitida'))->sum('monto');
        if ($monto <= 0 || $monto > (float) $liq->total - $notas + 0.00005) {
            throw new OperacionNoPermitida('La nota de crédito debe ser mayor a cero y no superar lo que queda del total.');
        }

        return NotaCreditoAerea::create(['numero' => Numeracion::tomar('aereo_nota_credito'), 'liquidacion_id' => $liq->id, 'fecha' => now()->toDateString(), 'monto' => $monto, 'motivo' => mb_substr($motivo, 0, 500),
            'tipo' => $tipo, 'estado_id' => Estado::idDe('aereo_nota_credito', 'emitida')]);
    }
}
