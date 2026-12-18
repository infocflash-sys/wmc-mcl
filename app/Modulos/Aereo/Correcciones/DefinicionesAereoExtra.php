<?php

namespace App\Modulos\Aereo\Correcciones;

use App\Modulos\Aereo\Modelos\K9Factura;
use App\Modulos\Aereo\Modelos\LiquidacionAerea;
use App\Modulos\Aereo\Modelos\OrdenEntrega;
use App\Modulos\Aereo\Modelos\Uld;
use App\Modulos\Aereo\Modelos\UldDevolucion;
use App\Modulos\Maestros\Modelos\EmpresaTransporte;

/*
 * CORRECCION CONTROLADA del resto del AEREO: orden de entrega (DO), ULD armada, devolucion de ULD, factura del proveedor K9 y liquidacion aerea.
 * Solo datos descriptivos: los importes de una liquidacion NO se editan (se anula con motivo y se genera de nuevo con el reemplazo); el nombre del
 * chofer, patente y datos de personas de la orden de entrega tampoco se tocan desde aqui.
 */
class DefinicionesAereoExtra
{
    /** @return array<string,array> entidad => definicion, para el motor de correcciones. */
    public static function definiciones(): array
    {
        return [
            'orden_entrega' => ['etiqueta' => 'Orden de entrega (DO)', 'modelo' => OrdenEntrega::class, 'permiso_corregir' => 'aereo.ordenes_entrega.corregir', 'permiso_forzar' => 'aereo.ordenes_entrega.forzar_estado',
                'ruta_ficha' => 'aereo.ordenes_entrega.show', 'resumen' => fn (OrdenEntrega $o) => 'DO ' . $o->numero, 'contextos' => ['orden_entrega' => fn (OrdenEntrega $o) => $o],
                'campos' => [
                    'metodo_custodia' => ['etiqueta' => 'Método de custodia', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:60']],
                    'sello_numero' => ['etiqueta' => 'Sello', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:40']],
                    'agente_mcl' => ['etiqueta' => 'Agente de MCL', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:120']],
                    'aceptado_para' => ['etiqueta' => 'Aceptado para', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:120']],
                    'tipo_screening_ccsf' => ['etiqueta' => 'Tipo de screening CCSF', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:60']],
                    'empresa_transporte_id' => ['etiqueta' => 'Empresa de transporte', 'tipo' => 'seleccion', 'reglas' => ['nullable', 'integer', 'exists:empresas_transporte,id'],
                        'opciones' => fn () => EmpresaTransporte::orderBy('nombre')->pluck('nombre', 'id')->all()],
                ]],
            'uld' => ['etiqueta' => 'ULD armada', 'modelo' => Uld::class, 'permiso_corregir' => 'aereo.ulds.corregir', 'permiso_forzar' => 'aereo.ulds.forzar_estado',
                'ruta_ficha' => 'aereo.ulds.show', 'resumen' => fn (Uld $u) => 'ULD ' . $u->numero, 'contextos' => ['uld' => fn (Uld $u) => $u, 'vuelo' => fn (Uld $u) => $u->vuelo],
                'campos' => [
                    'numero' => ['etiqueta' => 'Número de ULD', 'tipo' => 'texto', 'reglas' => ['string', 'max:20']],
                    'destino' => ['etiqueta' => 'Destino', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:20']],
                    'peso_bruto_manual_kg' => ['etiqueta' => 'Peso bruto manual (kg)', 'tipo' => 'decimal', 'reglas' => ['nullable', 'numeric', 'min:0', 'max:99999']],
                    'notas' => ['etiqueta' => 'Notas', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:1000']],
                ]],
            'uld_devolucion' => ['etiqueta' => 'Devolución de ULD', 'modelo' => UldDevolucion::class, 'permiso_corregir' => 'aereo.uld_devoluciones.corregir', 'permiso_forzar' => 'aereo.uld_devoluciones.forzar_estado',
                'ruta_ficha' => 'aereo.uld_devoluciones.show', 'resumen' => fn (UldDevolucion $d) => 'Devolución #' . $d->id, 'contextos' => ['uld_devolucion' => fn (UldDevolucion $d) => $d],
                'campos' => [
                    'destino' => ['etiqueta' => 'Destino', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:120']],
                    'total_declarado' => ['etiqueta' => 'Total declarado', 'tipo' => 'entero', 'reglas' => ['nullable', 'integer', 'min:0', 'max:999999']],
                    'notas' => ['etiqueta' => 'Notas', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:1000']],
                ]],
            'k9_factura' => ['etiqueta' => 'Factura K9 del proveedor', 'modelo' => K9Factura::class, 'permiso_corregir' => 'aereo.k9.corregir', 'permiso_forzar' => 'aereo.k9.forzar_estado',
                'ruta_ficha' => 'aereo.k9.index', 'ficha_id' => fn () => [], 'resumen' => fn (K9Factura $f) => 'Factura K9 ' . $f->numero, 'contextos' => ['k9_factura' => fn (K9Factura $f) => $f],
                'campos' => [
                    'numero' => ['etiqueta' => 'Número', 'tipo' => 'texto', 'reglas' => ['string', 'max:60']],
                    'cliente' => ['etiqueta' => 'Cliente', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:160']],
                ]],
            'liquidacion_aerea' => ['etiqueta' => 'Liquidación aérea', 'modelo' => LiquidacionAerea::class, 'permiso_corregir' => 'aereo.liquidaciones.corregir', 'permiso_forzar' => 'aereo.liquidaciones.forzar_estado',
                'ruta_ficha' => 'aereo.liquidaciones.show', 'resumen' => fn (LiquidacionAerea $l) => 'Liquidación ' . ($l->numero ?: '#' . $l->id), 'contextos' => ['aereo_liquidacion' => fn (LiquidacionAerea $l) => $l],
                'campos' => [
                    'referencia' => ['etiqueta' => 'Referencia', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:160']],
                    'facturar_a_nombre' => ['etiqueta' => 'Facturar a', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:160']],
                    'facturar_a_direccion' => ['etiqueta' => 'Dirección de facturación', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:255']],
                    'cuenta_numero' => ['etiqueta' => 'Número de cuenta', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:30']],
                    'plazo_etiqueta' => ['etiqueta' => 'Plazo (etiqueta)', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:30']],
                    'vence_el' => ['etiqueta' => 'Vence el', 'tipo' => 'texto', 'ayuda' => 'AAAA-MM-DD.', 'reglas' => ['nullable', 'date']],
                    'nota' => ['etiqueta' => 'Nota', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:2000']],
                ]],
        ];
    }
}
