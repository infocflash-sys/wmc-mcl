<?php

namespace App\Modulos\Aereo\Correcciones;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;

/**
 * CORRECCION CONTROLADA del BOOKING: que campos se pueden corregir, con que permiso y bajo que reglas de negocio.
 * El motor generico (ServicioCorrecciones) pone la transaccion, los puntos de no retorno, el libro y la auditoria.
 */
class DefinicionBooking
{
    /** Definicion completa que consume el motor: etiquetas, permisos, contextos, campos y validaciones. */
    public static function definicion(): array
    {
        return [
            'etiqueta' => 'Booking',
            'modelo' => Booking::class,
            'permiso_corregir' => 'aereo.bookings.corregir',
            'permiso_forzar' => 'aereo.bookings.forzar_estado',
            'ruta_ficha' => 'aereo.bookings.show',
            'resumen' => fn (Booking $b) => 'Booking #' . $b->id . ' · ' . $b->cliente->nombre . ' · vuelo ' . $b->vuelo->numero_vuelo,
            // De quien se puede mirar el estado para un punto de no retorno (el propio booking o su vuelo).
            'contextos' => [
                'booking' => fn (Booking $b) => $b,
                'vuelo' => fn (Booking $b) => $b->vuelo,
            ],
            'campos' => self::campos(),
            'validar' => fn (Booking $b, string $campo, mixed $valor) => self::validar($b, $campo, $valor),
        ];
    }

    /** Lista blanca de campos corregibles del booking, con su tipo y reglas de formato. */
    private static function campos(): array
    {
        return [
            'referencia' => ['etiqueta' => 'Referencia', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:80']],
            'observaciones' => ['etiqueta' => 'Observaciones', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:2000']],
            'tipo_booking_id' => ['etiqueta' => 'Tipo de booking', 'tipo' => 'seleccion', 'reglas' => ['integer'],
                'opciones' => fn () => TipoBooking::conEstado('activo')->orderBy('nombre')->pluck('nombre', 'id')->all()],
            'vuelo_id' => ['etiqueta' => 'Cambiar de vuelo', 'tipo' => 'seleccion', 'reglas' => ['integer'],
                'ayuda' => 'Solo vuelos que admitan bookings y de la misma aerolínea que los AWB de sus guías.',
                'opciones' => fn () => Vuelo::with('aerolinea')->get()->filter(fn (Vuelo $v) => $v->admiteBookings())
                    ->mapWithKeys(fn (Vuelo $v) => [$v->id => $v->numero_vuelo . ' · ' . $v->aerolinea->nombre . ' · ' . $v->salidaLocal()?->format('d/m/Y H:i')])->all()],
        ];
    }

    /** Reglas de negocio: el vuelo nuevo debe admitir bookings y tener la misma aerolinea que los AWB; el tipo debe estar activo. */
    private static function validar(Booking $b, string $campo, mixed $valor): ?string
    {
        if ($campo === 'vuelo_id') {
            $vuelo = Vuelo::with('aerolinea')->find($valor);
            if (! $vuelo) {
                return 'El vuelo no existe.';
            }
            if (! $vuelo->admiteBookings()) {
                return 'El vuelo de destino está cerrado o cancelado: no admite bookings.';
            }
            $prefijo = $vuelo->aerolinea->prefijo_awb;
            $ajenas = $prefijo ? $b->guias()->where('awb_normalizado', 'not like', $prefijo . '%')->count() : 0;
            if ($ajenas > 0) {
                return "{$ajenas} guía(s) del booking tienen AWB de otra aerolínea (el vuelo de destino usa el prefijo {$prefijo}).";
            }
        }
        if ($campo === 'tipo_booking_id' && ! TipoBooking::conEstado('activo')->whereKey($valor)->exists()) {
            return 'El tipo de booking no existe o está desactivado.';
        }

        return null;
    }
}
