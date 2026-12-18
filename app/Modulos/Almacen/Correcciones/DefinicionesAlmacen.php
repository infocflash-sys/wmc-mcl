<?php

namespace App\Modulos\Almacen\Correcciones;

use App\Modulos\Almacen\Modelos\AlmLiquidacion;
use App\Modulos\Almacen\Modelos\Despacho;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Almacen\Modelos\ReciboLinea;
use App\Modulos\Almacen\Modelos\ServicioEntrega;
use App\Modulos\Almacen\Modelos\ServicioOrden;
use App\Modulos\Almacen\Modelos\SrvLiquidacion;

/*
 * CORRECCION CONTROLADA de ALMACEN (Mantenimiento): recibo (WR), sus lineas, despacho en contenedor, orden de servicio de bodega, entrega y las
 * liquidaciones. Regla comun: solo se corrigen datos descriptivos; los importes de una liquidacion NO se tocan (se anula y se genera de nuevo) y el
 * circuito (estados) solo se fuerza con permiso aparte. Los puntos de no retorno (recibo despachado, liquidacion anulada...) los siembra
 * `MantenimientoAmpliadoSeeder` y se editan en Administracion.
 */
class DefinicionesAlmacen
{
    /** @return array<string,array> entidad => definicion, para el motor de correcciones. */
    public static function definiciones(): array
    {
        return [
            'recibo' => self::recibo(), 'recibo_linea' => self::linea(), 'despacho' => self::despacho(), 'servicio_orden' => self::orden(),
            'servicio_entrega' => self::entrega(), 'alm_liquidacion' => self::liquidacion(), 'srv_liquidacion' => self::liquidacionServicio(),
        ];
    }

    /** Base comun de una definicion: modelo, permisos propios del recurso y ficha. */
    private static function base(string $etiqueta, string $modelo, string $recurso, string $ruta): array
    {
        return ['etiqueta' => $etiqueta, 'modelo' => $modelo, 'permiso_corregir' => "almacen.{$recurso}.corregir", 'permiso_forzar' => "almacen.{$recurso}.forzar_estado", 'ruta_ficha' => $ruta];
    }

    /** Recibo (WR): datos de la carga; los totales se recalculan desde las lineas, no se editan. */
    private static function recibo(): array
    {
        return self::base('Recibo de almacén (WR)', Recibo::class, 'recibos', 'almacen.recibos.show') + [
            'resumen' => fn (Recibo $r) => 'Recibo ' . $r->numero, 'contextos' => ['alm_recibo' => fn (Recibo $r) => $r],
            'campos' => [
                'consignatario' => ['etiqueta' => 'Consignatario', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:160']],
                'empresa' => ['etiqueta' => 'Empresa', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:160']],
                'po_numero' => ['etiqueta' => 'PO', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:60']],
                'tipo_carga' => ['etiqueta' => 'Tipo de carga', 'tipo' => 'seleccion', 'reglas' => ['in:LOC,BOND'], 'opciones' => fn () => Recibo::TIPOS_CARGA],
                'puerto_origen' => ['etiqueta' => 'Puerto de origen', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:80']],
                'puerto_destino' => ['etiqueta' => 'Puerto de destino', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:80']],
                'awb_numero' => ['etiqueta' => 'AWB', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:30']],
                'orden_servicio_numero' => ['etiqueta' => 'Orden de servicio', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:40']],
                'piezas_declaradas' => ['etiqueta' => 'Piezas declaradas', 'tipo' => 'entero', 'reglas' => ['nullable', 'integer', 'min:0', 'max:9999999']],
                'observaciones' => ['etiqueta' => 'Observaciones', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:2000']],
            ],
        ];
    }

    /** Linea de recibo: pesos y medidas en las unidades de calculo; al corregir se recalculan los totales del recibo. */
    private static function linea(): array
    {
        return self::base('Línea de recibo', ReciboLinea::class, 'recibos', 'almacen.recibos.show') + [
            'ficha_id' => fn (ReciboLinea $l) => $l->recibo_id, 'resumen' => fn (ReciboLinea $l) => 'Línea ' . $l->orden . ' del recibo ' . $l->recibo->numero, 'contextos' => ['alm_recibo' => fn (ReciboLinea $l) => $l->recibo],
            'campos' => [
                'embalaje' => ['etiqueta' => 'Embalaje', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:30']],
                'cantidad' => ['etiqueta' => 'Cantidad', 'tipo' => 'entero', 'reglas' => ['integer', 'min:1', 'max:9999999']],
                'peso_kg' => ['etiqueta' => 'Peso (kg)', 'tipo' => 'decimal', 'reglas' => ['nullable', 'numeric', 'min:0', 'max:9999999']],
                'cbm' => ['etiqueta' => 'Volumen (m³)', 'tipo' => 'decimal', 'reglas' => ['nullable', 'numeric', 'min:0', 'max:99999']],
                'ubicacion' => ['etiqueta' => 'Ubicación', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:60']],
                'observaciones' => ['etiqueta' => 'Observaciones', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:1000']],
            ],
            'despues' => fn (ReciboLinea $l) => $l->recibo->recalcularTotales(),
        ];
    }

    /** Despacho en contenedor: datos del contenedor y del transporte; el circuito (salido, cancelado) no se edita aqui. */
    private static function despacho(): array
    {
        return self::base('Despacho en contenedor', Despacho::class, 'despachos', 'almacen.despachos.show') + [
            'resumen' => fn (Despacho $d) => 'Despacho ' . ($d->booking_numero ?: '#' . $d->id), 'contextos' => ['alm_despacho' => fn (Despacho $d) => $d],
            'campos' => [
                'booking_numero' => ['etiqueta' => 'Booking de la naviera', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:60']],
                'contenedor_numero' => ['etiqueta' => 'Contenedor', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:30']],
                'sello_numero' => ['etiqueta' => 'Sello', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:40']],
                'bol_numero' => ['etiqueta' => 'BOL', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:40']],
                'naviera' => ['etiqueta' => 'Naviera', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:80']],
                'drayage' => ['etiqueta' => 'Drayage', 'tipo' => 'booleano', 'reglas' => ['boolean']],
                'mercancia_peligrosa' => ['etiqueta' => 'Mercancía peligrosa', 'tipo' => 'booleano', 'reglas' => ['boolean']],
                'carga_parcial' => ['etiqueta' => 'Carga parcial', 'tipo' => 'booleano', 'reglas' => ['boolean']],
            ],
        ];
    }

    /** Orden de servicio de bodega: datos declarados de la carga; las fechas del circuito no se editan. */
    private static function orden(): array
    {
        return self::base('Orden de servicio de bodega', ServicioOrden::class, 'servicios', 'almacen.servicios.show') + [
            'resumen' => fn (ServicioOrden $o) => 'Orden ' . $o->numero, 'contextos' => ['alm_servicio_orden' => fn (ServicioOrden $o) => $o],
            'campos' => [
                'awb_numero' => ['etiqueta' => 'AWB', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:30']],
                'referencia' => ['etiqueta' => 'Referencia', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:120']],
                'piezas_declaradas' => ['etiqueta' => 'Piezas declaradas', 'tipo' => 'entero', 'reglas' => ['nullable', 'integer', 'min:0', 'max:9999999']],
                'peso_declarado_kg' => ['etiqueta' => 'Peso declarado (kg)', 'tipo' => 'decimal', 'reglas' => ['nullable', 'numeric', 'min:0', 'max:9999999']],
                'descripcion_carga' => ['etiqueta' => 'Descripción de la carga', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:500']],
                'notas' => ['etiqueta' => 'Notas', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:2000']],
            ],
        ];
    }

    /** Entrega de servicio: datos de la carga entregada. Se bloquea con la entrega ya completada. */
    private static function entrega(): array
    {
        return self::base('Entrega de servicio', ServicioEntrega::class, 'servicios', 'almacen.servicios.show') + [
            'resumen' => fn (ServicioEntrega $e) => 'Entrega ' . $e->numero, 'contextos' => ['alm_servicio_entrega' => fn (ServicioEntrega $e) => $e],
            'campos' => [
                'awb_numero' => ['etiqueta' => 'AWB', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:30']],
                'piezas' => ['etiqueta' => 'Piezas', 'tipo' => 'entero', 'reglas' => ['nullable', 'integer', 'min:0', 'max:9999999']],
                'peso_kg' => ['etiqueta' => 'Peso (kg)', 'tipo' => 'decimal', 'reglas' => ['nullable', 'numeric', 'min:0', 'max:9999999']],
                'sello_numero' => ['etiqueta' => 'Sello', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:40']],
                'notas_entrega' => ['etiqueta' => 'Notas de la entrega', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:2000']],
            ],
        ];
    }

    /** Liquidacion de almacen (contenedor): solo referencias; los importes no se editan (se anula y se genera de nuevo). */
    private static function liquidacion(): array
    {
        return self::base('Liquidación de almacén', AlmLiquidacion::class, 'liquidaciones', 'almacen.despachos.show') + [
            'ficha_id' => fn (AlmLiquidacion $l) => $l->despacho_id, 'resumen' => fn (AlmLiquidacion $l) => 'Liquidación ' . ($l->numero ?: '#' . $l->id), 'contextos' => ['alm_liquidacion' => fn (AlmLiquidacion $l) => $l],
            'campos' => [
                'referencia' => ['etiqueta' => 'Referencia', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:160']],
                'booking_numero' => ['etiqueta' => 'Booking', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:60']],
                'contenedor_numero' => ['etiqueta' => 'Contenedor', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:30']],
            ],
        ];
    }

    /** Liquidacion de servicios de bodega: solo referencias; los importes no se editan. */
    private static function liquidacionServicio(): array
    {
        return self::base('Liquidación de servicios de bodega', SrvLiquidacion::class, 'liquidaciones', 'almacen.servicios.show') + [
            'ficha_id' => fn (SrvLiquidacion $l) => $l->orden_id, 'resumen' => fn (SrvLiquidacion $l) => 'Liquidación de servicios ' . ($l->numero ?: '#' . $l->id), 'contextos' => ['alm_srv_liquidacion' => fn (SrvLiquidacion $l) => $l],
            'campos' => [
                'referencia' => ['etiqueta' => 'Referencia', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:160']],
                'awb_numero' => ['etiqueta' => 'AWB', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:30']],
                'po_numero' => ['etiqueta' => 'PO', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:60']],
            ],
        ];
    }
}
