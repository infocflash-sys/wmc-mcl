<?php

namespace App\Modulos\Almacen\Servicios;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Modulos\Almacen\Modelos\AlmCargo;
use App\Modulos\Almacen\Modelos\AlmLiquidacion;
use App\Modulos\Almacen\Modelos\Despacho;
use App\Modulos\Almacen\Modelos\ServicioOrden;
use App\Modulos\Almacen\Modelos\SrvCargo;
use App\Modulos\Almacen\Modelos\SrvLiquidacion;
use App\Modulos\Almacen\Modelos\SrvLiquidacionLinea;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Facades\DB;

/**
 * LIQUIDACIONES DE ALMACEN Y DE SERVICIOS DE BODEGA. Una liquidacion junta cargos pendientes: la de almacen, los de un despacho y los de los
 * recibos que salen en ese despacho; la de bodega, los de una orden de servicio. Al EMITIRLA los cargos pasan a "liquidado"; al COBRARLA
 * (solo bodega, como en la referencia) a "pagado"; al ANULARLA vuelven a "pendiente" (asi lo hace la referencia con sus facturas anuladas).
 * Importes con 4 decimales. La factura legal con una entidad fiscal queda para la integracion: esta liquidacion es su insumo.
 */
class ServicioLiquidacionesAlmacen
{
    /** Genera la liquidacion de un despacho con sus cargos pendientes (los del despacho y los de sus recibos). */
    public function generarDeDespacho(Despacho $d, ?int $plazoDias = null): AlmLiquidacion
    {
        $reciboIds = DB::table('alm_despacho_recibos')->where('despacho_id', $d->id)->pluck('recibo_id');
        $cargos = AlmCargo::withoutGlobalScopes()->whereHas('estado', fn ($e) => $e->where('codigo', 'pendiente'))->where(fn ($q) => $q->where('despacho_id', $d->id)->orWhereIn('recibo_id', $reciboIds))->get();
        if ($cargos->isEmpty()) {
            throw new OperacionNoPermitida('El despacho no tiene cargos pendientes para liquidar.');
        }
        if ($cargos->pluck('cliente_id')->unique()->count() > 1) {
            throw new OperacionNoPermitida('Los cargos pendientes son de más de un cliente: liquidar por separado.');
        }

        return DB::transaction(function () use ($d, $cargos, $plazoDias) {
            $subtotal = round($cargos->sum('total'), 4);
            $liq = AlmLiquidacion::create(['numero' => Numeracion::tomar('alm_liquidacion'), 'despacho_id' => $d->id, 'cliente_id' => $cargos->first()->cliente_id, 'booking_numero' => $d->booking_numero,
                'contenedor_numero' => $d->contenedor_numero, 'subtotal' => $subtotal, 'total' => $subtotal, 'plazo_dias' => $plazoDias, 'estado_id' => Estado::idDe('alm_liquidacion', 'borrador')]);
            $cargos->each(fn (AlmCargo $c) => $c->update(['liquidacion_id' => $liq->id]));

            return $liq;
        });
    }

    /** Cambia el estado de una liquidacion de almacen y mueve sus cargos: emitir -> liquidado; anular -> pendiente. */
    public function cambiarAlmacen(AlmLiquidacion $liq, string $codigo, ?string $motivo = null): void
    {
        DB::transaction(function () use ($liq, $codigo, $motivo) {
            $liq->cambiarEstado($codigo, $motivo);
            if ($codigo === 'emitida') {
                $liq->update(['emitida_el' => now()->toDateString(), 'vence_el' => $liq->plazo_dias ? now()->addDays($liq->plazo_dias)->toDateString() : null]);
                $liq->cargos()->get()->each(fn (AlmCargo $c) => $c->cambiarEstado('liquidado'));
            }
            if ($codigo === 'anulada') {
                $liq->update(['motivo_anulacion' => $motivo]);
                $liq->cargos()->get()->each(fn (AlmCargo $c) => $c->estaEn('liquidado') && $c->cambiarEstado('pendiente', 'Liquidación anulada: ' . $motivo));
            }
        });
    }

    /** Genera la liquidacion de una orden de servicio con sus cargos pendientes; copia cada cargo como linea. */
    public function generarDeOrden(ServicioOrden $o, ?string $plazoEtiqueta = null, ?int $plazoDias = null): SrvLiquidacion
    {
        $cargos = SrvCargo::withoutGlobalScopes()->where('orden_id', $o->id)->whereHas('estado', fn ($e) => $e->where('codigo', 'pendiente'))->get();
        if ($cargos->isEmpty()) {
            throw new OperacionNoPermitida('La orden no tiene cargos pendientes para liquidar.');
        }

        return DB::transaction(function () use ($o, $cargos, $plazoEtiqueta, $plazoDias) {
            $total = round($cargos->sum('monto'), 4);
            $liq = SrvLiquidacion::create(['numero' => Numeracion::tomar('alm_srv_liquidacion'), 'orden_id' => $o->id, 'cliente_id' => $o->cliente_id, 'referencia' => $o->numero, 'awb_numero' => $o->awb_numero,
                'subtotal' => $total, 'total' => $total, 'plazo_etiqueta' => $plazoEtiqueta, 'plazo_dias' => $plazoDias, 'estado_id' => Estado::idDe('alm_srv_liquidacion', 'borrador')]);
            foreach ($cargos as $c) {
                SrvLiquidacionLinea::create(['liquidacion_id' => $liq->id, 'servicio_tipo' => $c->servicio_tipo, 'descripcion' => $c->descripcion, 'cantidad' => $c->cantidad, 'unidad' => $c->unidad,
                    'precio' => $c->precio, 'monto' => $c->monto, 'almacenaje_dias' => $c->almacenaje_dias, 'estado_id' => Estado::idDe('alm_srv_liq_linea', 'vigente')]);
                $c->update(['liquidacion_id' => $liq->id]);
            }

            return $liq;
        });
    }

    /** Cambia el estado de una liquidacion de bodega: emitir -> cargos liquidados; pagar -> pagados; anular -> pendientes. */
    public function cambiarBodega(SrvLiquidacion $liq, string $codigo, ?string $motivo = null): void
    {
        DB::transaction(function () use ($liq, $codigo, $motivo) {
            $liq->cambiarEstado($codigo, $motivo);
            $cargos = SrvCargo::withoutGlobalScopes()->where('liquidacion_id', $liq->id)->get();
            match ($codigo) {
                'emitida' => $this->emitirBodega($liq, $cargos),
                'pagada' => [$liq->update(['pagada_el' => now()->toDateString()]), $cargos->each(fn (SrvCargo $c) => $c->estaEn('liquidado') && $c->cambiarEstado('pagado'))],
                'anulada' => [$liq->update(['motivo_anulacion' => $motivo]), $cargos->each(fn (SrvCargo $c) => ! $c->estaEn('pendiente') && $c->cambiarEstado('pendiente', 'Liquidación anulada: ' . $motivo))],
                default => null,
            };
        });
    }

    /** Emision de bodega: fija fechas (vencimiento por plazo) y pasa los cargos a liquidado. */
    private function emitirBodega(SrvLiquidacion $liq, $cargos): void
    {
        $liq->update(['emitida_el' => now()->toDateString(), 'vence_el' => $liq->plazo_dias ? now()->addDays($liq->plazo_dias)->toDateString() : null]);
        $cargos->each(fn (SrvCargo $c) => $c->cambiarEstado('liquidado'));
    }
}
