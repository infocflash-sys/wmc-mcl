<?php

namespace App\Modulos\Aereo\Correcciones;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Reglas\ReglaAwb;
use Illuminate\Support\Facades\Validator;

/**
 * CORRECCION CONTROLADA de la GUIA (AWB): que campos se pueden corregir, con que permiso y bajo que reglas de negocio.
 * El motor generico (ServicioCorrecciones) pone la transaccion, los puntos de no retorno, el libro y la auditoria.
 */
class DefinicionGuia
{
    /** Definicion completa que consume el motor: etiquetas, permisos, contextos, campos, validaciones y efectos posteriores. */
    public static function definicion(): array
    {
        return [
            'etiqueta' => 'Guía (AWB)',
            'modelo' => Guia::class,
            'permiso_corregir' => 'aereo.guias.corregir',
            'permiso_forzar' => 'aereo.guias.forzar_estado',
            'ruta_ficha' => 'aereo.guias.show',
            'resumen' => fn (Guia $g) => 'AWB ' . substr($g->awb_normalizado, 0, 3) . '-' . substr($g->awb_normalizado, 3) . ' · ' . $g->booking->cliente->nombre,
            // De quien se puede mirar el estado para un punto de no retorno (la propia guia, su booking o su vuelo).
            'contextos' => [
                'guia' => fn (Guia $g) => $g,
                'booking' => fn (Guia $g) => $g->booking,
                'vuelo' => fn (Guia $g) => $g->booking->vuelo,
                // Manifiesto vigente de la guia (null si no tiene): con manifiesto cargado ya no se cambian pesos ni piezas.
                'manifiesto' => fn (Guia $g) => \App\Modulos\Aereo\Modelos\Manifiesto::withoutGlobalScopes()->where('guia_id', $g->id)->conEstado('vigente')->first(),
            ],
            'campos' => self::campos(),
            'validar' => fn (Guia $g, string $campo, mixed $valor) => self::validar($g, $campo, $valor),
            // Al mover de booking o forzar el estado, los bookings recalculan el suyo.
            'despues' => function (Guia $g, string $campo, mixed $anterior): void {
                if ($campo === 'booking_id') {
                    Booking::find($anterior)?->sincronizarEstadoPorGuias();
                }
                $g->refresh()->booking->sincronizarEstadoPorGuias();
            },
        ];
    }

    /** Lista blanca de campos corregibles de la guia, con su tipo y reglas de formato. */
    private static function campos(): array
    {
        return [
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
        ];
    }

    /** Reglas de negocio por campo (AWB valido y no repetido, piezas >= recibidas, mover solo dentro del mismo cliente). Devuelve el error o null. */
    private static function validar(Guia $g, string $campo, mixed $valor): ?string
    {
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
            return self::validarMovimiento($g, (int) $valor);
        }

        return null;
    }

    /** Mover la guia a otro booking: debe existir, ser otro, del mismo cliente, admitir guias, sin AWB repetido y de la misma aerolinea. */
    private static function validarMovimiento(Guia $g, int $idDestino): ?string
    {
        $destino = Booking::find($idDestino);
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

        return null;
    }
}
