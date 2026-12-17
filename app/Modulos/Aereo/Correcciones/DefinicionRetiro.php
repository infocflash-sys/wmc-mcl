<?php

namespace App\Modulos\Aereo\Correcciones;

use App\Modulos\Aereo\Modelos\Retiro;

/**
 * CORRECCION CONTROLADA del RETIRO: ubicaciones, agente, programacion y notas. Se bloquea con el retiro cancelado.
 */
class DefinicionRetiro
{
    /** Definicion que consume el motor. */
    public static function definicion(): array
    {
        return [
            'etiqueta' => 'Retiro',
            'modelo' => Retiro::class,
            'permiso_corregir' => 'aereo.retiros.corregir',
            'permiso_forzar' => 'aereo.retiros.forzar_estado',
            'ruta_ficha' => 'aereo.retiros.show',
            'resumen' => fn (Retiro $r) => 'Retiro ' . $r->numero,
            'contextos' => ['retiro' => fn (Retiro $r) => $r],
            'campos' => [
                'agente_mcl' => ['etiqueta' => 'Agente MCL', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:120']],
                'ubicacion_retiro' => ['etiqueta' => 'Ubicación de retiro', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:255']],
                'ubicacion_entrega' => ['etiqueta' => 'Ubicación de entrega', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:255']],
                'retiro_programado_en' => ['etiqueta' => 'Retiro programado', 'tipo' => 'texto', 'ayuda' => 'AAAA-MM-DD HH:MM:SS en UTC.', 'reglas' => ['nullable', 'date']],
                'notas' => ['etiqueta' => 'Notas', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:2000']],
            ],
        ];
    }
}
