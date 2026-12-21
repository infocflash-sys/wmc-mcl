<?php

namespace App\Modulos\Aereo\Servicios\Screening;

/** Validacion de un numero de guia aerea (AWB): 11 digitos = prefijo de aerolinea (3) + serie (7) + digito verificador (serie modulo 7). */
class ValidadorAwb
{
    /** Deja solo los 11 digitos (acepta "729-95363682", "729–95363682" con guion largo o sin guion); null si no son 11. */
    public static function normalizar(string $texto): ?string
    {
        $digitos = preg_replace('/\D/', '', $texto);

        return strlen($digitos) === 11 ? $digitos : null;
    }

    /** ¿El digito verificador coincide? (los 7 digitos de la serie modulo 7 deben ser el ultimo digito). */
    public static function valido(string $awb11): bool
    {
        return strlen($awb11) === 11 && ((int) substr($awb11, 3, 7)) % 7 === (int) $awb11[10];
    }
}
