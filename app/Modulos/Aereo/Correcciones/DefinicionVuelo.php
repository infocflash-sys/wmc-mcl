<?php

namespace App\Modulos\Aereo\Correcciones;

use App\Modulos\Aereo\Modelos\Vuelo;

/**
 * CORRECCION CONTROLADA del VUELO: numero, horarios y marca de compartido. La aerolinea y los aeropuertos no se tocan
 * (cambiarlos rompe el prefijo de los AWB y los cargos). Se bloquea con el vuelo cerrado o cancelado.
 */
class DefinicionVuelo
{
    /** Definicion que consume el motor (campos, permisos, contextos y resumen). */
    public static function definicion(): array
    {
        return [
            'etiqueta' => 'Vuelo',
            'modelo' => Vuelo::class,
            'permiso_corregir' => 'aereo.vuelos.corregir',
            'permiso_forzar' => 'aereo.vuelos.forzar_estado',
            'ruta_ficha' => 'aereo.vuelos.show',
            'resumen' => fn (Vuelo $v) => 'Vuelo ' . $v->numero_vuelo . ' · ' . $v->aerolinea->nombre,
            'contextos' => ['vuelo' => fn (Vuelo $v) => $v],
            'campos' => [
                'numero_vuelo' => ['etiqueta' => 'Número de vuelo', 'tipo' => 'texto', 'reglas' => ['string', 'max:20']],
                'salida_programada' => ['etiqueta' => 'Salida programada', 'tipo' => 'texto', 'ayuda' => 'AAAA-MM-DD HH:MM:SS en UTC.', 'reglas' => ['date']],
                'corte_documentos' => ['etiqueta' => 'Corte de documentos', 'tipo' => 'texto', 'ayuda' => 'AAAA-MM-DD HH:MM:SS en UTC; vacío = sin corte.', 'reglas' => ['nullable', 'date']],
                'compartido' => ['etiqueta' => 'Vuelo compartido', 'tipo' => 'booleano', 'reglas' => ['boolean']],
            ],
        ];
    }
}
