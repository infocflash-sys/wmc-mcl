<?php

namespace App\Modulos\Portal\Servicios;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Reglas\ReglaAwb;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * PORTAL DE CLIENTES — carga por el propio cliente (individual o masiva pegada en pantalla; sin Excel ni API).
 * Reglas: el cliente siempre es el del usuario conectado (nunca se elige), solo se carga sobre vuelos que admiten
 * bookings y bookings propios que admiten guias, y la masiva es todo-o-nada (si una linea falla no se guarda ninguna).
 * Replica el QUE de produccion (el cliente crea sus bookings y guias); lo demas lo valida el modelo igual que en interno.
 */
class ServicioCargaCliente
{
    /** Vuelos sobre los que se puede reservar (sin el filtro por cliente: el cliente aun no tiene bookings ahi). */
    public static function vuelosDisponibles()
    {
        return Vuelo::withoutGlobalScopes()->with(['aerolinea', 'origen', 'destino'])
            ->whereIn('estado_id', [Estado::idDe('vuelo', 'borrador'), Estado::idDe('vuelo', 'abierto'), Estado::idDe('vuelo', 'en_proceso'), Estado::idDe('vuelo', 'reabierto')])
            ->orderBy('salida_programada')->get();
    }

    /** Crea un booking del cliente indicado sobre un vuelo disponible; el cliente lo fija el sistema, no el formulario. */
    public static function crearBooking(int $clienteId, array $datos): Booking
    {
        $vuelo = Vuelo::withoutGlobalScopes()->find($datos['vuelo_id'] ?? 0);
        if (! $vuelo || ! $vuelo->admiteBookings()) {
            throw new OperacionNoPermitida('El vuelo elegido no admite bookings.');
        }
        if (! TipoBooking::conEstado('activo')->whereKey($datos['tipo_booking_id'] ?? 0)->exists()) {
            throw new OperacionNoPermitida('El tipo de booking no existe o está desactivado.');
        }
        $booking = new Booking([
            'vuelo_id' => $vuelo->id, 'cliente_id' => $clienteId, 'tipo_booking_id' => $datos['tipo_booking_id'],
            'referencia' => $datos['referencia'] ?? null, 'observaciones' => $datos['observaciones'] ?? null,
        ]);
        $booking->estado_id = Estado::idDe('booking', 'solicitado');
        $booking->save();

        return $booking;
    }

    /** Crea una guia en el booking (que ya viene filtrado a los del cliente). Lanza ValidationException o OperacionNoPermitida. */
    public static function crearGuia(Booking $booking, array $datos): Guia
    {
        $prefijo = $booking->vuelo->aerolinea->prefijo_awb ?: null;
        $v = Validator::make($datos, [
            'awb_normalizado' => ['required', 'string', new ReglaAwb($prefijo)],
            'piezas_declaradas' => ['required', 'integer', 'min:1', 'max:100000'],
            'peso_bruto_kg' => ['required', 'numeric', 'min:0.001', 'max:999999'],
            'peso_cobrable_kg' => ['required', 'numeric', 'min:0.001', 'max:999999'],
            'tiene_mercancia_peligrosa' => ['nullable', 'boolean'],
            'tiene_baterias_litio' => ['nullable', 'boolean'],
        ]);
        $d = $v->validate();
        $awb = preg_replace('/\D/', '', $d['awb_normalizado']);
        if (Guia::where('booking_id', $booking->id)->where('awb_normalizado', $awb)->exists()) {
            throw ValidationException::withMessages(['awb_normalizado' => 'Esa guía ya está cargada en este booking.']);
        }
        $guia = new Guia([
            'booking_id' => $booking->id, 'awb_normalizado' => $awb, 'piezas_declaradas' => $d['piezas_declaradas'],
            'peso_bruto_kg' => $d['peso_bruto_kg'], 'peso_cobrable_kg' => $d['peso_cobrable_kg'],
            'tiene_mercancia_peligrosa' => (bool) ($d['tiene_mercancia_peligrosa'] ?? false), 'tiene_baterias_litio' => (bool) ($d['tiene_baterias_litio'] ?? false),
        ]);
        $guia->estado_id = Estado::idDe('guia', 'pendiente');
        $guia->save();

        return $guia;
    }

    /**
     * Carga masiva: una guia por linea "AWB ; piezas ; peso bruto ; peso cobrable [; peligrosa ; litio]" (separador ; o tabulacion
     * o coma). Todo o nada. Devuelve [guias creadas, errores por linea]; si hay errores no se guardo ninguna.
     */
    public static function cargaMasiva(Booking $booking, string $texto): array
    {
        $lineas = array_values(array_filter(array_map('trim', preg_split('/\R/', $texto)), fn ($l) => $l !== ''));
        $errores = [];
        $vistos = [];
        $creadas = 0;
        if (! $lineas) {
            return [0, ['Pegue al menos una línea.']];
        }
        if (count($lineas) > 500) {
            return [0, ['Máximo 500 líneas por carga.']];
        }
        DB::beginTransaction();
        foreach ($lineas as $i => $linea) {
            $n = $i + 1;
            try {
                $datos = self::interpretar($linea);
                $awb = preg_replace('/\D/', '', $datos['awb_normalizado'] ?? '');
                if (isset($vistos[$awb])) {
                    throw new OperacionNoPermitida("la guía {$awb} está repetida en la carga (línea {$vistos[$awb]})");
                }
                $vistos[$awb] = $n;
                self::crearGuia($booking, $datos);
                $creadas++;
            } catch (ValidationException $e) {
                $errores[] = "Línea {$n}: " . collect($e->errors())->flatten()->implode(' ');
            } catch (OperacionNoPermitida $e) {
                $errores[] = "Línea {$n}: " . $e->getMessage();
            }
        }
        $errores ? DB::rollBack() : DB::commit();
        if (! $errores) {
            $booking->sincronizarEstadoPorGuias();
        }

        return [$errores ? 0 : $creadas, $errores];
    }

    /** Convierte una linea de texto en los campos de la guia (decimales con coma admitidos si el separador no es la coma). */
    private static function interpretar(string $linea): array
    {
        $sep = str_contains($linea, "\t") ? "\t" : (str_contains($linea, ';') ? ';' : ',');
        $c = array_map('trim', explode($sep, $linea));
        if (count($c) < 4) {
            throw new OperacionNoPermitida('faltan columnas (AWB; piezas; peso bruto; peso cobrable)');
        }
        $num = fn ($x) => $sep === ',' ? $x : str_replace(',', '.', $x);
        $si = fn ($x) => in_array(mb_strtolower((string) $x), ['1', 'si', 'sí', 's', 'x', 'true'], true);

        return [
            'awb_normalizado' => $c[0], 'piezas_declaradas' => $c[1], 'peso_bruto_kg' => $num($c[2]), 'peso_cobrable_kg' => $num($c[3]),
            'tiene_mercancia_peligrosa' => $si($c[4] ?? ''), 'tiene_baterias_litio' => $si($c[5] ?? ''),
        ];
    }
}
