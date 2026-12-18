<?php

namespace App\Modulos\Mantenimiento\Servicios;

use App\Modulos\Almacen\Modelos\AlmLiquidacion;
use App\Modulos\Almacen\Modelos\Despacho;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Almacen\Modelos\ServicioEntrega;
use App\Modulos\Almacen\Modelos\ServicioOrden;
use App\Modulos\Almacen\Modelos\SrvLiquidacion;
use App\Modulos\Aereo\Modelos\LiquidacionAerea;
use App\Modulos\Aereo\Modelos\OrdenEntrega;
use App\Modulos\Aereo\Modelos\Uld;
use App\Modulos\Avianca\Modelos\AviGuia;
use App\Modulos\Avianca\Modelos\AviVuelo;
use App\Modulos\Avianca\Modelos\Liquidacion;
use App\Modulos\Aereo\Modelos\K9Factura;
use App\Modulos\Aereo\Modelos\UldDevolucion;
use App\Modulos\Almacen\Modelos\ReciboLinea;
use App\Modulos\Avianca\Modelos\PalletTag;
use App\Modulos\Transporte\Modelos\Factura;
use App\Modulos\Transporte\Modelos\Llegada;

/*
 * BUSCADOR DE MANTENIMIENTO para lo que se sumo despues del aereo: almacen, Avianca, transporte, liquidaciones, ULD y ordenes de entrega.
 * Devuelve filas [etiqueta, entidad, id] para la pantalla de entrada; cada una lleva a la correccion controlada de esa entidad.
 */
class BuscadorAmpliado
{
    /** Busca por numero, AWB, contenedor o referencia en todas las entidades corregibles nuevas (maximo 8 por tipo). */
    public static function buscar(string $q): array
    {
        $r = [];
        $like = "%{$q}%";
        $add = function ($filas, string $entidad, callable $texto) use (&$r) {
            foreach ($filas as $f) {
                $r[] = [$texto($f) . ' · ' . $f->estado->nombre, $entidad, $f->id];
            }
        };
        $add(Recibo::withoutGlobalScopes()->where(fn ($x) => $x->where('numero', 'like', $like)->orWhere('awb_numero', 'like', $like)->orWhere('po_numero', 'like', $like))->limit(8)->get(), 'recibo', fn ($f) => 'Recibo de almacén ' . $f->numero);
        $add(Despacho::withoutGlobalScopes()->where(fn ($x) => $x->where('booking_numero', 'like', $like)->orWhere('contenedor_numero', 'like', $like))->limit(8)->get(), 'despacho', fn ($f) => 'Despacho ' . ($f->booking_numero ?: '#' . $f->id));
        $add(ServicioOrden::withoutGlobalScopes()->where(fn ($x) => $x->where('numero', 'like', $like)->orWhere('awb_numero', 'like', $like))->limit(8)->get(), 'servicio_orden', fn ($f) => 'Orden de servicio ' . $f->numero);
        $add(ServicioEntrega::withoutGlobalScopes()->where('numero', 'like', $like)->limit(8)->get(), 'servicio_entrega', fn ($f) => 'Entrega de servicio ' . $f->numero);
        $add(AlmLiquidacion::withoutGlobalScopes()->where('numero', 'like', $like)->limit(8)->get(), 'alm_liquidacion', fn ($f) => 'Liquidación de almacén ' . $f->numero);
        $add(SrvLiquidacion::withoutGlobalScopes()->where('numero', 'like', $like)->limit(8)->get(), 'srv_liquidacion', fn ($f) => 'Liquidación de servicios ' . $f->numero);
        $add(AviVuelo::where('numero_vuelo', 'like', $like)->limit(8)->get(), 'avi_vuelo', fn ($f) => 'Vuelo de Avianca ' . $f->numero_vuelo);
        $add(AviGuia::where('awb_numero', 'like', $like)->limit(8)->get(), 'avi_guia', fn ($f) => 'Guía de Avianca ' . $f->awb_numero);
        $add(Liquidacion::where('numero', 'like', $like)->limit(8)->get(), 'avi_liquidacion', fn ($f) => 'Liquidación de Avianca ' . $f->numero);
        $add(Factura::where('numero', 'like', $like)->limit(8)->get(), 'trp_factura', fn ($f) => 'Factura de transporte ' . $f->numero);
        $add(OrdenEntrega::where('numero', 'like', $like)->limit(8)->get(), 'orden_entrega', fn ($f) => 'Orden de entrega ' . $f->numero);
        $add(Uld::where('numero', 'like', $like)->limit(8)->get(), 'uld', fn ($f) => 'ULD ' . $f->numero);
        $add(LiquidacionAerea::withoutGlobalScopes()->where(fn ($x) => $x->where('numero', 'like', $like)->orWhere('referencia', 'like', $like))->limit(8)->get(), 'liquidacion_aerea', fn ($f) => 'Liquidación aérea ' . ($f->numero ?: '#' . $f->id));

        // Sin ficha propia: se llega desde aqui a la correccion.
        $add(ReciboLinea::withoutGlobalScopes()->whereHas('recibo', fn ($x) => $x->where('numero', 'like', $like))->limit(8)->get(), 'recibo_linea', fn ($f) => 'Línea ' . $f->orden . ' del recibo ' . $f->recibo->numero);
        $add(PalletTag::where('pallet_numero', 'like', $like)->limit(8)->get(), 'avi_pallet_tag', fn ($f) => 'Pallet tag ' . $f->pallet_numero);
        $add(Llegada::where(fn ($x) => $x->where('equipo', 'like', $like)->orWhere('dia', 'like', $like))->limit(8)->get(), 'trp_llegada', fn ($f) => 'Llegada de camión ' . $f->dia . ' ' . $f->hora);
        $add(K9Factura::where('numero', 'like', $like)->limit(8)->get(), 'k9_factura', fn ($f) => 'Factura K9 ' . $f->numero);
        $add(UldDevolucion::where(fn ($x) => $x->where('destino', 'like', $like)->when(ctype_digit($q), fn ($y) => $y->orWhere('id', (int) $q)))->limit(8)->get(), 'uld_devolucion', fn ($f) => 'Devolución de ULD #' . $f->id);

        return $r;
    }
}
