<?php

namespace App\Modulos\Aereo\Servicios\Screening;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Nucleo\Estados\Estado;

/**
 * Cruce de un AWB del certificado con un booking, por las 3 vias de la referencia:
 *  1. awb_2da_pierna: el AWB es el de una guia del booking (columna awb_normalizado).  [inferido: en MCL "awb_2nd_leg"]
 *  2. mawb: el AWB es el master/origen de una guia (awb_origen_normalizado); el certificado cubre al booking completo. [inferido]
 *  3. booking_simple: igual que (1) pero el booking es de tipo "simple". En los datos de MCL las 276 coincidencias "simple_booking" son bookings de tipo simple.
 * Solo se consideran bookings vivos (no cancelados). Si hay mas de uno el cruce es AMBIGUO y no se adivina: va a resolucion manual.
 * Sin coincidencia exacta se sugieren AWB parecidos (hasta 2 digitos distintos), como el "near_match" de MCL.
 */
class ConciliadorAwb
{
    /** Devuelve ['booking' => Booking|null, 'metodo' => ?string, 'motivo' => ?string, 'sugerencia' => ?string]. */
    public function buscar(string $awb): array
    {
        foreach (['awb_normalizado' => null, 'awb_origen_normalizado' => 'mawb'] as $columna => $metodoFijo) {
            $ids = $this->bookingsVivos(Guia::withoutGlobalScopes()->where($columna, $awb)->pluck('booking_id')->unique());
            if (count($ids) > 1) {
                return ['booking' => null, 'metodo' => null, 'motivo' => 'El AWB coincide con más de un booking vivo (#' . implode(', #', $ids) . '): resuélvalo a mano.', 'sugerencia' => null];
            }
            if (count($ids) === 1) {
                $booking = Booking::withoutGlobalScopes()->with('tipo')->find($ids[0]);

                return ['booking' => $booking, 'metodo' => $metodoFijo ?? ($booking->tipo?->codigo === 'simple' ? 'booking_simple' : 'awb_2da_pierna'), 'motivo' => null, 'sugerencia' => null];
            }
        }

        return ['booking' => null, 'metodo' => null, 'motivo' => 'Ningún booking vivo tiene ese AWB.', 'sugerencia' => $this->parecidos($awb)];
    }

    /** De una lista de ids de booking, los que no estan cancelados. */
    private function bookingsVivos($ids): array
    {
        return Booking::withoutGlobalScopes()->whereIn('id', $ids)->where('estado_id', '!=', Estado::idDe('booking', 'cancelado'))->pluck('id')->all();
    }

    /** AWB de guias vivas con el mismo prefijo de aerolinea y hasta 2 digitos de diferencia (texto corto para mostrar). */
    private function parecidos(string $awb): ?string
    {
        $candidatos = Guia::withoutGlobalScopes()->where('awb_normalizado', 'like', substr($awb, 0, 3) . '%')->limit(2000)->pluck('awb_normalizado')->unique();
        $cerca = $candidatos->filter(fn ($c) => $c !== $awb && levenshtein($c, $awb) <= 2)->take(3)
            ->map(fn ($c) => substr($c, 0, 3) . '-' . substr($c, 3) . ' (' . levenshtein($c, $awb) . ' díg. distinto)');

        return $cerca->isEmpty() ? null : $cerca->implode('; ');
    }
}
