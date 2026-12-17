<?php

namespace App\Modulos\Avianca\Servicios;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Modulos\Avianca\Modelos\AviGuia;
use App\Modulos\Avianca\Modelos\AviVuelo;
use App\Modulos\Avianca\Modelos\Liquidacion;
use App\Modulos\Avianca\Modelos\LiquidacionCargo;
use App\Modulos\Avianca\Modelos\LiquidacionLinea;
use App\Modulos\Avianca\Modelos\LiquidacionVuelo;
use App\Modulos\Avianca\Modelos\PalletTagLinea;
use App\Modulos\Avianca\Modelos\Tarifa;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * LIQUIDACION DE HANDLING de Avianca/Tampa. Regla de la referencia (verificada con sus facturas en borrador, 97,6 % de las 1.575 lineas
 * coinciden al centavo): por cada guia de un vuelo DESPACHADO del periodo, kilos facturables = suma de los kilos de sus etiquetas de
 * pallet (las duplicadas no cuentan); si no tiene etiquetas, el peso bruto. Total de la linea = kilos x tarifa por kg (redondeo a
 * centavos). El resto de las diferencias de la referencia es porque su borrador congela los pesos al generarse y los pallets se
 * corrigen despues: aca tambien se congela al generar (snapshot en las lineas).
 * Un vuelo no se liquida dos veces: se excluyen los que ya estan en una liquidacion no anulada.
 */
class ServicioLiquidacion
{
    /** Tarifa vigente del cliente en la fecha dada (la mas reciente que ya empezo y no termino). */
    public function tarifaVigente(int $clienteId, Carbon $fecha): Tarifa
    {
        $t = Tarifa::where('cliente_id', $clienteId)->whereHas('estado', fn ($e) => $e->where('codigo', 'vigente'))
            ->where(fn ($q) => $q->whereNull('vigente_desde')->orWhere('vigente_desde', '<=', $fecha))
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', $fecha))
            ->orderByDesc('vigente_desde')->first();
        if (! $t) {
            throw new OperacionNoPermitida('El cliente no tiene una tarifa de handling vigente para esa fecha.');
        }
        if ($t->modo !== 'plana') {
            throw new OperacionNoPermitida('La tarifa escalonada no está confirmada en la referencia: solo se liquida con tarifa plana.');
        }

        return $t;
    }

    /** Vuelos despachados del periodo que todavia no estan en una liquidacion vigente. */
    public function vuelosLiquidables(Carbon $inicio, Carbon $fin)
    {
        $yaLiquidados = LiquidacionVuelo::whereHas('liquidacion', fn ($l) => $l->whereHas('estado', fn ($e) => $e->where('codigo', '!=', 'anulada')))
            ->whereNotNull('vuelo_id')->pluck('vuelo_id');

        return AviVuelo::whereHas('estado', fn ($e) => $e->where('codigo', 'despachado'))
            ->whereBetween('salida_en', [$inicio->copy()->startOfDay(), $fin->copy()->endOfDay()])->whereNotIn('id', $yaLiquidados)->orderBy('salida_en')->get();
    }

    /** Kilos facturables de una guia: excepcion manual, o suma de pallets activos, o peso bruto. */
    public function kilosFacturables(AviGuia $g): float
    {
        if ($g->kg_facturable_manual !== null) {
            return (float) $g->kg_facturable_manual;
        }
        $pallets = PalletTagLinea::where('awb_numero', $g->awb_numero)->whereHas('estado', fn ($e) => $e->where('codigo', 'vigente'))
            ->whereHas('palletTag', fn ($p) => $p->where('vuelo_id', $g->vuelo_id)->whereHas('estado', fn ($e) => $e->where('codigo', 'activo')))->sum('peso_kg');

        return $pallets > 0 ? (float) $pallets : (float) $g->peso_bruto_kg;
    }

    /** Genera el borrador del periodo para un cliente: una linea por guia facturable de cada vuelo liquidable. */
    public function generar(int $clienteId, Carbon $inicio, Carbon $fin, ?string $referencia = null): Liquidacion
    {
        $tarifa = $this->tarifaVigente($clienteId, $fin);
        $vuelos = $this->vuelosLiquidables($inicio, $fin);
        if ($vuelos->isEmpty()) {
            throw new OperacionNoPermitida('No hay vuelos despachados sin liquidar en ese período.');
        }

        return DB::transaction(function () use ($clienteId, $inicio, $fin, $referencia, $tarifa, $vuelos) {
            $liq = Liquidacion::create([
                'numero' => Numeracion::tomar('avi_liquidacion'), 'cliente_id' => $clienteId, 'tarifa_id' => $tarifa->id, 'origen_tipo' => 'calculada',
                'periodo_etiqueta' => $inicio->format('Y-m-d') . ' a ' . $fin->format('Y-m-d'), 'periodo_inicio' => $inicio, 'periodo_fin' => $fin,
                'vence_el' => $fin->copy()->addDays($tarifa->plazo_dias), 'referencia' => $referencia ?? $vuelos->pluck('numero_vuelo')->implode(', '),
                'modo' => $tarifa->modo, 'tarifa_kg' => $tarifa->tarifa_kg, 'moneda' => $tarifa->moneda, 'estado_id' => Estado::idDe('avi_liquidacion', 'borrador'),
            ]);
            foreach ($vuelos as $v) {
                $kgVuelo = $this->lineasDelVuelo($liq, $v, (float) $tarifa->tarifa_kg);
                LiquidacionVuelo::create(['liquidacion_id' => $liq->id, 'vuelo_id' => $v->id, 'numero_vuelo' => $v->numero_vuelo, 'fecha' => $v->salida_en?->toDateString(),
                    'kg_total' => $kgVuelo, 'estado_id' => Estado::idDe('avi_liq_vuelo', 'incluido')]);
            }
            $liq->recalcular();

            return $liq->fresh();
        });
    }

    /** Crea las lineas de un vuelo y devuelve sus kilos facturables. */
    private function lineasDelVuelo(Liquidacion $liq, AviVuelo $v, float $tarifaKg): float
    {
        $kgVuelo = 0;
        foreach ($v->guias()->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'))->where('facturable', true)->get() as $g) {
            $kg = $this->kilosFacturables($g);
            $kgVuelo += $kg;
            LiquidacionLinea::create(['liquidacion_id' => $liq->id, 'numero_vuelo' => $v->numero_vuelo, 'awb_numero' => $g->awb_numero, 'fecha' => $v->salida_en?->toDateString(),
                'kg_bruto' => $g->peso_bruto_kg ?? 0, 'kg_facturable' => $kg, 'piezas' => $g->piezas, 'tarifa_kg' => $tarifaKg, 'total' => round($kg * $tarifaKg, 2),
                'estado_id' => Estado::idDe('avi_liq_linea', 'vigente')]);
        }

        return $kgVuelo;
    }

    /** Excluye una linea del borrador (con motivo en la auditoria) y recalcula; el vuelo sigue incluido. */
    public function excluirLinea(Liquidacion $liq, int $lineaId, string $motivo): void
    {
        $liq->exigirBorrador();
        LiquidacionLinea::where('liquidacion_id', $liq->id)->findOrFail($lineaId)->cambiarEstado('excluida', $motivo);
        $liq->recalcular();
    }

    /** Agrega un cargo manual al borrador (cantidad x tarifa). */
    public function agregarCargo(Liquidacion $liq, string $descripcion, float $cantidad, float $tarifa): LiquidacionCargo
    {
        $liq->exigirBorrador();
        $c = LiquidacionCargo::create(['liquidacion_id' => $liq->id, 'descripcion' => $descripcion, 'cantidad' => $cantidad, 'tarifa' => $tarifa,
            'total' => round($cantidad * $tarifa, 2), 'estado_id' => Estado::idDe('avi_liq_cargo', 'vigente')]);
        $liq->recalcular();

        return $c;
    }

    /** Pasa la liquidacion al estado siguiente; al emitir se fija la fecha. Reabrir y anular exigen motivo. */
    public function cambiarEstado(Liquidacion $liq, string $codigo, ?string $motivo = null): void
    {
        $liq->cambiarEstado($codigo, $motivo);
        if ($codigo === 'emitida') {
            $liq->update(['emitida_el' => now()->toDateString()]);
        }
        if ($codigo === 'anulada') {
            $liq->update(['motivo_anulacion' => $motivo]);
        }
    }
}
