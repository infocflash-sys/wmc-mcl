<?php

namespace App\Nucleo\Seguridad;

/**
 * Codigos de un solo uso por tiempo (TOTP, RFC 6238) compatibles con Google Authenticator, Microsoft Authenticator y Authy:
 * SHA-1, 6 digitos, intervalos de 30 segundos. Sin dependencias externas.
 */
class Totp
{
    private const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    public const INTERVALO = 30;

    /** Secreto aleatorio de 160 bits en base32 (32 caracteres). */
    public static function generarSecreto(): string
    {
        return self::base32(random_bytes(20));
    }

    /** Codifica bytes en base32 (RFC 4648) sin relleno. */
    public static function base32(string $binario): string
    {
        $bits = '';
        foreach (str_split($binario) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $salida = '';
        foreach (str_split($bits, 5) as $grupo) {
            $salida .= self::ALFABETO[bindec(str_pad($grupo, 5, '0'))];
        }

        return $salida;
    }

    /** Decodifica base32 a bytes (ignora espacios y mayusculas). */
    public static function desdeBase32(string $texto): string
    {
        $bits = '';
        foreach (str_split(strtoupper(str_replace([' ', '='], '', $texto))) as $c) {
            $pos = strpos(self::ALFABETO, $c);
            if ($pos !== false) {
                $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
            }
        }
        $salida = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $salida .= chr(bindec($byte));
            }
        }

        return $salida;
    }

    /** Codigo de 6 digitos para un intervalo de tiempo dado (numero de pasos de 30 s desde 1970). */
    public static function codigo(string $secreto, int $paso): string
    {
        $hmac = hash_hmac('sha1', pack('J', $paso), self::desdeBase32($secreto), true);
        $desplazamiento = ord($hmac[19]) & 0x0F;
        $numero = ((ord($hmac[$desplazamiento]) & 0x7F) << 24) | (ord($hmac[$desplazamiento + 1]) << 16)
            | (ord($hmac[$desplazamiento + 2]) << 8) | ord($hmac[$desplazamiento + 3]);

        return str_pad((string) ($numero % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Verifica un codigo aceptando un intervalo antes y uno despues (desfase de reloj del telefono).
     * Devuelve el paso que coincidio, o null si no coincide o ese paso ya se uso (`$ultimoPaso`): un codigo no sirve dos veces.
     */
    public static function verificar(string $secreto, string $codigo, ?int $ultimoPaso = null, ?int $ahora = null): ?int
    {
        $codigo = preg_replace('/\D/', '', $codigo);
        if (strlen($codigo) !== 6) {
            return null;
        }
        $actual = intdiv($ahora ?? time(), self::INTERVALO);
        foreach ([0, -1, 1] as $desfase) {
            $paso = $actual + $desfase;
            if (hash_equals(self::codigo($secreto, $paso), $codigo)) {
                return ($ultimoPaso !== null && $paso <= $ultimoPaso) ? null : $paso;
            }
        }

        return null;
    }

    /** Direccion otpauth:// que leen las aplicaciones autenticadoras (se muestra como QR). */
    public static function uri(string $secreto, string $cuenta, string $emisor = 'WMS MCL'): string
    {
        return 'otpauth://totp/' . rawurlencode($emisor . ':' . $cuenta) . '?secret=' . $secreto . '&issuer=' . rawurlencode($emisor) . '&algorithm=SHA1&digits=6&period=30';
    }
}
