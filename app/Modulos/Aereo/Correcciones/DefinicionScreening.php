<?php

namespace App\Modulos\Aereo\Correcciones;

use App\Modulos\Aereo\Modelos\Screening;

/**
 * CORRECCION CONTROLADA del SCREENING del booking: datos de la revision (MAWB, AWB, ULD, equipo, representante) y conteos de piezas.
 * Se bloquea con el booking despachado o cancelado y con el vuelo cerrado o cancelado. La ficha del screening se abre por el booking.
 */
class DefinicionScreening
{
    /** Definicion que consume el motor. */
    public static function definicion(): array
    {
        return [
            'etiqueta' => 'Screening',
            'modelo' => Screening::class,
            'permiso_corregir' => 'aereo.screenings.corregir',
            'permiso_forzar' => 'aereo.screenings.forzar_estado',
            'ruta_ficha' => 'aereo.screenings.show',
            'ficha_id' => fn (Screening $s) => $s->booking_id,
            'resumen' => fn (Screening $s) => 'Screening del booking #' . $s->booking_id,
            'contextos' => ['screening' => fn (Screening $s) => $s, 'booking' => fn (Screening $s) => $s->booking, 'vuelo' => fn (Screening $s) => $s->booking->vuelo],
            'campos' => [
                'piezas_total' => ['etiqueta' => 'Piezas totales', 'tipo' => 'entero', 'reglas' => ['integer', 'min:0', 'max:99999']],
                'piezas_verificadas' => ['etiqueta' => 'Piezas verificadas', 'tipo' => 'entero', 'reglas' => ['integer', 'min:0', 'max:99999']],
                'piezas_revisadas' => ['etiqueta' => 'Piezas revisadas', 'tipo' => 'entero', 'reglas' => ['integer', 'min:0', 'max:99999']],
                'mawb' => ['etiqueta' => 'MAWB', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:30']],
                'awb' => ['etiqueta' => 'AWB', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:30']],
                'uld' => ['etiqueta' => 'ULD', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:30']],
                'equipo_screening' => ['etiqueta' => 'Equipo de screening', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:60']],
                'representante_mcl' => ['etiqueta' => 'Representante MCL', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:80']],
            ],
            'validar' => fn (Screening $s, string $campo, mixed $valor) => in_array($campo, ['piezas_verificadas', 'piezas_revisadas'], true) && $s->piezas_total !== null && (int) $valor > (int) $s->piezas_total
                ? 'No puede superar las piezas totales.' : null,
        ];
    }
}
