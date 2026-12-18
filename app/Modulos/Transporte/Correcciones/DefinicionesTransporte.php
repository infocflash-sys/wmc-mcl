<?php

namespace App\Modulos\Transporte\Correcciones;

use App\Modulos\Transporte\Modelos\Factura;
use App\Modulos\Transporte\Modelos\Llegada;

/*
 * CORRECCION CONTROLADA de TRANSPORTE TERCERIZADO (Mantenimiento): factura del proveedor (fechas) y llegada de camion (equipo, origen y motivo).
 * El total y las lineas de la factura no se editan (se anula con motivo y se carga de nuevo): asi la revision contra la tarifa no se puentea.
 */
class DefinicionesTransporte
{
    /** @return array<string,array> entidad => definicion, para el motor de correcciones. */
    public static function definiciones(): array
    {
        return [
            'trp_factura' => ['etiqueta' => 'Factura de proveedor de transporte', 'modelo' => Factura::class, 'permiso_corregir' => 'transporte.facturas.corregir', 'permiso_forzar' => 'transporte.facturas.forzar_estado',
                'ruta_ficha' => 'transporte.facturas.show', 'resumen' => fn (Factura $f) => 'Factura ' . $f->numero, 'contextos' => ['trp_factura' => fn (Factura $f) => $f],
                'campos' => [
                    'fecha' => ['etiqueta' => 'Fecha', 'tipo' => 'texto', 'ayuda' => 'AAAA-MM-DD.', 'reglas' => ['date']],
                    'vence' => ['etiqueta' => 'Vencimiento', 'tipo' => 'texto', 'ayuda' => 'AAAA-MM-DD; vacío = sin vencimiento.', 'reglas' => ['nullable', 'date']],
                ]],
            'trp_llegada' => ['etiqueta' => 'Llegada de camión', 'modelo' => Llegada::class, 'permiso_corregir' => 'transporte.llegadas.corregir', 'permiso_forzar' => 'transporte.llegadas.forzar_estado',
                'ruta_ficha' => 'transporte.llegadas.index', 'ficha_id' => fn () => [], 'resumen' => fn (Llegada $l) => 'Llegada del ' . $l->dia . ' ' . $l->hora, 'contextos' => ['trp_llegada' => fn (Llegada $l) => $l],
                'campos' => [
                    'equipo' => ['etiqueta' => 'Equipo', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:40']],
                    'origen' => ['etiqueta' => 'Origen', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:80']],
                    'motivo' => ['etiqueta' => 'Motivo', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:255']],
                ]],
        ];
    }
}
