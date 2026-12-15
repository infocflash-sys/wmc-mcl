<?php

namespace App\Modulos\Aereo\Correcciones;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Reglas\ReglaAwb;
use Illuminate\Support\Facades\Validator;

/**
 * Que se puede corregir en el modulo AEREO (guias y bookings), con que permiso y bajo que reglas de negocio.
 * El motor generico (ServicioCorrecciones) pone la transaccion, los puntos de no retorno, el libro de correcciones
 * y la auditoria; aqui solo se declara lo propio del aereo.
 *
 * Entidades futuras (manifiestos, liquidaciones...) agregan su propio proveedor en config/correcciones.php.
 */
class DefinicionesAereo
{
    public static function definiciones(): array
    {
        return [
            'guia' => [
                'etiqueta' => 'Guía (AWB)',
                'modelo' => Guia::class,
                'permiso_corregir' => 'aereo.guias.corregir',
                'permiso_forzar' => 'aereo.guias.forzar_estado',
                'ruta_ficha' => 'aereo.guias.show',
                'resumen' => fn (Guia $g) => 'AWB ' . substr($g->awb_normalizado, 0, 3) . '-' . substr($g->awb_normalizado, 3) . ' · ' . $g->booking->cliente->nombre,
                // De quien se puede mirar el estado para un punto de no retorno.
                'contextos' => [
                    'guia' => fn (Guia $g) => $g,
                    'booking' => fn (Guia $g) => $g->booking,
                    'vuelo' => fn (Guia $g) => $g->booking->vuelo,
                ],
                'campos' => [
                    'awb_normalizado' => ['etiqueta' => 'Número de AWB', 'tipo' => 'texto', 'ayuda' => '11 dígitos con el prefijo de la aerolínea del vuelo y dígito verificador.', 'reglas' => ['string', 'max:20']],
                    'piezas_declaradas' => ['etiqueta' => 'Piezas declaradas', 'tipo' => 'entero', 'reglas' => ['integer', 'min:1', 'max:99999']],
                    'peso_bruto_kg' => ['etiqueta' => 'Peso bruto (kg)', 'tipo' => 'decimal', 'reglas' => ['numeric', 'min:0', 'max:999999']],
                    'peso_cobrable_kg' => ['etiqueta' => 'Peso cobrable (kg)', 'tipo' => 'decimal', 'reglas' => ['numeric', 'min:0', 'max:999999']],
                    'tiene_mercancia_peligrosa' => ['etiqueta' => 'Mercancía peligrosa', 'tipo' => 'booleano', 'reglas' => ['boolean']],
                    'tiene_baterias_litio' => ['etiqueta' => 'Baterías de litio', 'tipo' => 'booleano', 'reglas' => ['boolean']],
                    'booking_id' => ['etiqueta' => 'Mover a otro booking', 'tipo' => 'seleccion', 'reglas' => ['integer'],
                        'ayuda' => 'Solo bookings del mismo cliente que admitan guías.',
                        'opciones' => fn (Guia $g) => Booking::with('vuelo')->where('cliente_id', $g->booking->cliente_id)->get()
                            ->filter(fn (Booking $b) => $b->admiteGuias())
                            ->mapWithKeys(fn (Booking $b) => [$b->id => '#' . $b->id . ' · vuelo ' . $b->vuelo->numero_vuelo . ($b->referencia ? ' · ' . $b->referencia : '')])->all()],
                ],
                'validar' => function (Guia $g, string $campo, mixed $valor): ?string {
                    if ($campo === 'awb_normalizado') {
                        $awb = preg_replace('/\D/', '', (string) $valor);
                        $v = Validator::make(['awb' => $awb], ['awb' => [new ReglaAwb($g->booking->vuelo->aerolinea->prefijo_awb)]]);
                        if ($v->fails()) {
                            return $v->errors()->first('awb');
                        }
                        if (Guia::where('booking_id', $g->booking_id)->where('awb_normalizado', $awb)->where('id', '<>', $g->id)->exists()) {
                            return 'Ya existe otra guía con ese AWB en este booking.';
                        }
                    }
                    if ($campo === 'piezas_declaradas' && $valor < $g->piezasRecibidas()) {
                        return "Ya se recibieron {$g->piezasRecibidas()} piezas: no se puede declarar menos.";
                    }
                    if ($campo === 'booking_id') {
                        $destino = Booking::find($valor);
                        if (! $destino) {
                            return 'El booking de destino no existe.';
                        }
                        if ((int) $destino->id === (int) $g->booking_id) {
                            return 'La guía ya pertenece a ese booking.';
                        }
                        if ((int) $destino->cliente_id !== (int) $g->booking->cliente_id) {
                            return 'No se puede mover una guía a un booking de otro cliente.';
                        }
                        if (! $destino->admiteGuias()) {
                            return 'El booking de destino no admite guías (cancelado o despachado).';
                        }
                        if (Guia::where('booking_id', $destino->id)->where('awb_normalizado', $g->awb_normalizado)->exists()) {
                            return 'El booking de destino ya tiene una guía con ese AWB.';
                        }
                        $prefijo = $destino->vuelo->aerolinea->prefijo_awb;
                        if ($prefijo && substr($g->awb_normalizado, 0, 3) !== $prefijo) {
                            return "El AWB no corresponde a la aerolínea del vuelo de destino (prefijo {$prefijo}).";
                        }
                    }

                    return null;
                },
                // Al mover de booking o forzar el estado, los bookings recalculan el suyo.
                'despues' => function (Guia $g, string $campo, mixed $anterior): void {
                    if ($campo === 'booking_id') {
                        Booking::find($anterior)?->sincronizarEstadoPorGuias();
                    }
                    $g->refresh()->booking->sincronizarEstadoPorGuias();
                },
            ],

            'booking' => [
                'etiqueta' => 'Booking',
                'modelo' => Booking::class,
                'permiso_corregir' => 'aereo.bookings.corregir',
                'permiso_forzar' => 'aereo.bookings.forzar_estado',
                'ruta_ficha' => 'aereo.bookings.show',
                'resumen' => fn (Booking $b) => 'Booking #' . $b->id . ' · ' . $b->cliente->nombre . ' · vuelo ' . $b->vuelo->numero_vuelo,
                'contextos' => [
                    'booking' => fn (Booking $b) => $b,
                    'vuelo' => fn (Booking $b) => $b->vuelo,
                ],
                'campos' => [
                    'referencia' => ['etiqueta' => 'Referencia', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:80']],
                    'observaciones' => ['etiqueta' => 'Observaciones', 'tipo' => 'texto', 'reglas' => ['nullable', 'string', 'max:2000']],
                    'tipo_booking_id' => ['etiqueta' => 'Tipo de booking', 'tipo' => 'seleccion', 'reglas' => ['integer'],
                        'opciones' => fn () => TipoBooking::conEstado('activo')->orderBy('nombre')->pluck('nombre', 'id')->all()],
                    'vuelo_id' => ['etiqueta' => 'Cambiar de vuelo', 'tipo' => 'seleccion', 'reglas' => ['integer'],
                        'ayuda' => 'Solo vuelos que admitan bookings y de la misma aerolínea que los AWB de sus guías.',
                        'opciones' => fn () => Vuelo::with('aerolinea')->get()->filter(fn (Vuelo $v) => $v->admiteBookings())
                            ->mapWithKeys(fn (Vuelo $v) => [$v->id => $v->numero_vuelo . ' · ' . $v->aerolinea->nombre . ' · ' . $v->salidaLocal()?->format('d/m/Y H:i')])->all()],
                ],
                'validar' => function (Booking $b, string $campo, mixed $valor): ?string {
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
                },
            ],
        ];
    }
}
