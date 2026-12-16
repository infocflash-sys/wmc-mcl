<?php

namespace App\Console\Conciliacion;

use Carbon\Carbon;
use Illuminate\Support\Str;

/*
 * NORMALIZACION de los valores sucios de la referencia: fechas en formatos mezclados, aerolineas escritas de muchas
 * formas (o con una direccion en lugar del nombre), destinos con texto libre ("EZE PAX", "BOG - BOGOTA") y AWB con guiones.
 * Son funciones puras: reciben el valor original y devuelven el valor limpio (o null si no se puede interpretar);
 * quien las llama decide si anota un "pendiente".
 */
class Normaliza
{
    /** Zona horaria operativa: las fechas de la referencia vienen sin zona y se interpretan como hora de Miami (defecto #18). */
    public const ZONA_OPERATIVA = 'America/New_York';

    /** Aerolineas reconocibles por el inicio de su nombre: patron => [codigo IATA, prefijo AWB, nombre]. */
    private const AEROLINEAS = [
        '/^latam/i' => ['LA', '045', 'LATAM Cargo'], '/^avianca/i' => ['AV', '134', 'Avianca Cargo'],
        '/^kalit/i' => ['K4', '272', 'Kalitta Air'], '/^amerijet/i' => ['M6', '810', 'Amerijet'],
        '/^emirates/i' => ['EK', '176', 'Emirates SkyCargo'], '/^american/i' => ['AA', '001', 'American Airlines Cargo'],
        '/^united/i' => ['UA', '016', 'United Cargo'], '/^atlas/i' => ['5Y', '369', 'Atlas Air'],
        '/^(aerolineas arg|ar pax)/i' => ['AR', '044', 'Aerolíneas Argentinas Cargo'],
        '/^sunrise/i' => [null, null, 'Sunrise Cargo'], '/^tristar/i' => [null, null, 'TriStar'],
    ];

    /** Destinos conocidos: IATA => [pais, ciudad, zona horaria]. Los no listados quedan con pais por definir. */
    private const AEROPUERTOS = [
        'BOG' => ['CO', 'Bogotá', 'America/Bogota'], 'MDE' => ['CO', 'Medellín', 'America/Bogota'], 'EZE' => ['AR', 'Buenos Aires', 'America/Argentina/Buenos_Aires'],
        'SDQ' => ['DO', 'Santo Domingo', 'America/Santo_Domingo'], 'MVD' => ['UY', 'Montevideo', 'America/Montevideo'], 'SJO' => ['CR', 'San José', 'America/Costa_Rica'],
        'GRU' => ['BR', 'São Paulo', 'America/Sao_Paulo'], 'VCP' => ['BR', 'Campinas', 'America/Sao_Paulo'], 'GIG' => ['BR', 'Río de Janeiro', 'America/Sao_Paulo'],
        'LIM' => ['PE', 'Lima', 'America/Lima'], 'SCL' => ['CL', 'Santiago', 'America/Santiago'], 'SAL' => ['SV', 'San Salvador', 'America/El_Salvador'],
        'LHR' => ['GB', 'Londres', 'Europe/London'], 'UIO' => ['EC', 'Quito', 'America/Guayaquil'], 'SJU' => ['PR', 'San Juan', 'America/Puerto_Rico'],
        'ASU' => ['PY', 'Asunción', 'America/Asuncion'], 'MIA' => ['US', 'Miami', 'America/New_York'],
    ];

    /** Interpreta una fecha de la referencia y la devuelve en UTC ('Y-m-d H:i:s'), o null si no es una fecha valida. */
    public static function fechaUtc(?string $texto): ?string
    {
        $texto = trim((string) $texto);
        if ($texto === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}/', $texto)) {
            return null;                                         // "04/22T20:00", "elc (bst) pick up...": no se puede interpretar
        }
        try {
            return Carbon::parse($texto, self::ZONA_OPERATIVA)->utc()->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    /** True si el texto trae solo la fecha (sin hora): el corte de un dia sin hora se toma al final de ese dia. */
    public static function soloFecha(?string $texto): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) $texto));
    }

    /** AWB de 11 digitos sin guion, o null si no tiene exactamente 11 digitos. */
    public static function awb(?string $texto): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $texto);

        return strlen($digitos) === 11 ? $digitos : null;
    }

    /** Reconoce la aerolinea por su nombre: [IATA|null, prefijo|null, nombre] o null si el texto no es una aerolinea (p. ej. una direccion). */
    public static function aerolinea(?string $texto): ?array
    {
        $limpio = trim(preg_replace('/\s+/', ' ', (string) $texto));
        foreach (self::AEROLINEAS as $patron => $datos) {
            if (preg_match($patron, $limpio)) {
                return $datos;
            }
        }

        return null;
    }

    /** Primer codigo IATA (3 letras) de la lista de destinos de un vuelo (JSON de textos libres), o null si no hay. */
    public static function destino(?string $json): ?string
    {
        $lista = json_decode((string) $json, true);
        $primero = is_array($lista) ? (string) ($lista[0] ?? '') : '';

        return preg_match('/\b([A-Z]{3})\b/', strtoupper($primero), $m) ? $m[1] : null;
    }

    /** Datos del aeropuerto [pais, ciudad, zona horaria]; los desconocidos quedan sin pais y con la zona operativa. */
    public static function aeropuerto(string $iata): array
    {
        return self::AEROPUERTOS[$iata] ?? [null, null, self::ZONA_OPERATIVA];
    }

    /** Codigo de cliente: nombre en mayusculas sin acentos ni simbolos, max. 24 caracteres (la unicidad la resuelve quien lo usa). */
    public static function codigoCliente(string $nombre): string
    {
        $base = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($nombre)));

        return substr($base !== '' ? $base : 'CLIENTE', 0, 24);
    }

    /** Texto booleano de la referencia ("N", "", "0", null) a bool: solo un valor real cuenta como "si". */
    public static function afirmativo(mixed $valor): bool
    {
        $v = strtoupper(trim((string) $valor));

        return ! in_array($v, ['', 'N', 'NO', '0', 'FALSE', 'NULL'], true);
    }
}
