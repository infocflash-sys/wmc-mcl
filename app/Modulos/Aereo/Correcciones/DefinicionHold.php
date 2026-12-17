<?php

namespace App\Modulos\Aereo\Correcciones;

use App\Modulos\Aereo\Modelos\Hold;

/**
 * CORRECCION CONTROLADA del HOLD de carga: marcas de bolsa/caja y notas de CBP. La instruccion y la liberacion no se
 * corrigen aqui (son parte del circuito). Se bloquea con el hold completado.
 */
class DefinicionHold
{
    /** Definicion que consume el motor. */
    public static function definicion(): array
    {
        return [
            'etiqueta' => 'Hold',
            'modelo' => Hold::class,
            'permiso_corregir' => 'aereo.holds.corregir',
            'permiso_forzar' => 'aereo.holds.forzar_estado',
            'ruta_ficha' => 'aereo.holds.show',
            'resumen' => fn (Hold $h) => 'Hold #' . $h->id . ' · guía ' . $h->guia->awb_normalizado,
            'contextos' => ['hold' => fn (Hold $h) => $h],
            'campos' => [
                'tiene_bolsa' => ['etiqueta' => 'Tiene bolsa', 'tipo' => 'booleano', 'reglas' => ['boolean']],
                'tiene_caja' => ['etiqueta' => 'Tiene caja', 'tipo' => 'booleano', 'reglas' => ['boolean']],
                'notas_cbp' => ['etiqueta' => 'Notas de CBP', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:2000']],
            ],
        ];
    }
}
