<?php

namespace App\Modulos\Aereo\Correcciones;

use App\Modulos\Aereo\Modelos\Manifiesto;

/**
 * CORRECCION CONTROLADA del MANIFIESTO de bolsas de una guia: los totales que trae el archivo (bolsas, paquetes, kg) y el nombre del
 * archivo. El archivo mismo se reemplaza subiendo una version nueva (pantalla de documentos de la correccion). Se bloquea con el
 * manifiesto reemplazado, la guia despachada o cancelada y el vuelo cerrado o cancelado.
 */
class DefinicionManifiesto
{
    /** Definicion que consume el motor. */
    public static function definicion(): array
    {
        return [
            'etiqueta' => 'Manifiesto',
            'modelo' => Manifiesto::class,
            'permiso_corregir' => 'aereo.manifiestos.corregir',
            'permiso_forzar' => 'aereo.manifiestos.forzar_estado',
            'ruta_ficha' => 'aereo.manifiestos.show',
            'resumen' => fn (Manifiesto $m) => 'Manifiesto v' . $m->version . ' · guía ' . $m->guia->awb_normalizado,
            'contextos' => ['manifiesto' => fn (Manifiesto $m) => $m, 'guia' => fn (Manifiesto $m) => $m->guia, 'vuelo' => fn (Manifiesto $m) => $m->guia->booking->vuelo],
            'campos' => [
                'total_bolsas' => ['etiqueta' => 'Total de bolsas', 'tipo' => 'entero', 'reglas' => ['integer', 'min:0', 'max:999999']],
                'total_paquetes' => ['etiqueta' => 'Total de paquetes', 'tipo' => 'entero', 'reglas' => ['integer', 'min:0', 'max:9999999']],
                'total_kg' => ['etiqueta' => 'Total kg', 'tipo' => 'decimal', 'reglas' => ['numeric', 'min:0', 'max:9999999']],
                'archivo_nombre' => ['etiqueta' => 'Nombre del archivo', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:190']],
            ],
        ];
    }
}
