<?php

namespace App\Modulos\CuentaCorriente\Servicios;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Modulos\Aereo\Modelos\LiquidacionAerea;
use App\Modulos\Aereo\Servicios\ServicioLiquidacionAerea;
use App\Modulos\CuentaCorriente\Modelos\Recibo;
use App\Modulos\CuentaCorriente\Modelos\ReciboImputacion;
use App\Modulos\CuentaCorriente\Modelos\ReciboPago;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * COBRANZA: emite y anula recibos. Reglas:
 *  - El total del recibo es la suma de sus medios de pago; lo imputado a facturas no puede superarlo y el resto queda "a cuenta" (baja el saldo igual).
 *  - Cada imputacion se registra como cobro de la liquidacion aerea (ServicioLiquidacionAerea::cobrar), asi la factura pasa a cobrada cuando se cubre.
 *  - Solo se imputa a facturas emitidas del mismo cliente y sin superar su saldo. Anular un recibo anula sus cobros y vuelve las facturas a emitida.
 */
class ServicioRecibos
{
    public function __construct(private ServicioLiquidacionAerea $liquidaciones)
    {
    }

    /** Facturas aereas emitidas con saldo pendiente de un cliente, las mas antiguas primero (orden en que se imputa en automatico). */
    public function facturasAbiertas(int $clienteId): Collection
    {
        return LiquidacionAerea::withoutGlobalScopes()->where('cliente_id', $clienteId)->whereHas('estado', fn ($e) => $e->where('codigo', 'emitida'))
            ->orderBy('fecha_comercial')->orderBy('id')->get()->map(fn ($l) => (object) ['liq' => $l, 'saldo' => $this->liquidaciones->saldo($l)])->filter(fn ($f) => $f->saldo > 0.00005)->values();
    }

    /**
     * Emite un recibo. `$pagos` = [[medio, monto, referencia]]; `$imputaciones` = [liquidacion_id => monto]; con `$auto` el total se reparte
     * entre las facturas abiertas mas antiguas hasta agotarse (lo que sobre queda a cuenta).
     */
    public function emitir(int $clienteId, string $fecha, array $pagos, array $imputaciones, bool $auto = false, ?string $observaciones = null): Recibo
    {
        $pagos = array_values(array_filter($pagos, fn ($p) => (float) ($p['monto'] ?? 0) > 0));
        $total = round(array_sum(array_map(fn ($p) => (float) $p['monto'], $pagos)), 4);
        if ($total <= 0) {
            throw new OperacionNoPermitida('El recibo necesita al menos un medio de pago con importe.');
        }
        $imputaciones = $auto ? $this->repartir($clienteId, $total) : array_filter(array_map('floatval', $imputaciones), fn ($m) => $m > 0);
        if (round(array_sum($imputaciones), 4) > $total + 0.00005) {
            throw new OperacionNoPermitida('Lo imputado a facturas supera el total del recibo.');
        }

        return DB::transaction(function () use ($clienteId, $fecha, $pagos, $total, $imputaciones, $observaciones) {
            $recibo = Recibo::create(['numero' => Numeracion::tomar('cc_recibo'), 'cliente_id' => $clienteId, 'fecha' => $fecha, 'total' => $total, 'moneda' => LibroCuentaCorriente::MONEDA,
                'observaciones' => $observaciones, 'estado_id' => Estado::idDe('cc_recibo', 'vigente')]);
            foreach ($pagos as $p) {
                ReciboPago::create(['recibo_id' => $recibo->id, 'medio' => $p['medio'], 'monto' => $p['monto'], 'referencia' => $p['referencia'] ?? null, 'estado_id' => Estado::idDe('cc_recibo_pago', 'vigente')]);
            }
            $medio = count($pagos) === 1 ? $pagos[0]['medio'] : 'otro';
            foreach ($imputaciones as $liqId => $monto) {
                $this->imputar($recibo, $clienteId, (int) $liqId, (float) $monto, $medio, $fecha);
            }

            return $recibo->load('pagos', 'imputaciones');
        });
    }

    /** Cobra una factura con el recibo: valida que sea del cliente y deja la imputacion enlazada con su cobro. */
    private function imputar(Recibo $recibo, int $clienteId, int $liqId, float $monto, string $medio, string $fecha): void
    {
        $liq = LiquidacionAerea::withoutGlobalScopes()->find($liqId);
        if (! $liq || $liq->cliente_id !== $clienteId) {
            throw new OperacionNoPermitida('Una factura imputada no pertenece al cliente del recibo.');
        }
        $cobro = $this->liquidaciones->cobrar($liq, $monto, $medio, 'Recibo ' . $recibo->numero, $fecha);
        $cobro->update(['recibo_id' => $recibo->id]);
        ReciboImputacion::create(['recibo_id' => $recibo->id, 'liquidacion_id' => $liq->id, 'cobro_id' => $cobro->id, 'monto' => $monto, 'estado_id' => Estado::idDe('cc_recibo_imputacion', 'vigente')]);
    }

    /** Reparte un total entre las facturas abiertas, de la mas antigua a la mas nueva, sin superar el saldo de cada una. */
    private function repartir(int $clienteId, float $total): array
    {
        $resto = $total;
        $reparto = [];
        foreach ($this->facturasAbiertas($clienteId) as $f) {
            if ($resto <= 0.00005) {
                break;
            }
            $monto = round(min($resto, $f->saldo), 4);
            $reparto[$f->liq->id] = $monto;
            $resto = round($resto - $monto, 4);
        }

        return $reparto;
    }

    /** Anula el recibo con motivo: anula sus cobros (las facturas vuelven a emitida si estaban cobradas) y marca medios e imputaciones como anulados. */
    public function anular(Recibo $recibo, string $motivo): void
    {
        if (! $recibo->estaEn('vigente')) {
            throw new OperacionNoPermitida('Solo un recibo vigente se puede anular.');
        }
        DB::transaction(function () use ($recibo, $motivo) {
            foreach ($recibo->imputaciones as $i) {
                $this->liquidaciones->anularCobro($i->cobro, $motivo);
                $i->cambiarEstado('anulado', $motivo);
            }
            foreach ($recibo->pagos as $p) {
                $p->cambiarEstado('anulado', $motivo);
            }
            $recibo->update(['motivo_anulacion' => $motivo]);
            $recibo->cambiarEstado('anulado', $motivo);
        });
    }
}
