<?php

namespace App\Nucleo\Reglas;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/*
 * Regla de validacion: rechaza fechas centinela (defecto #14: fechas cerca de 1970 en la referencia). Una fecha plausible cae entre 2000 y 2100.
 */
class FechaPlausible implements ValidationRule
{
    /** Falla si la fecha es ilegible o cae fuera de 2000-2100. */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $t = strtotime((string) $value);
        if ($t === false || (int) date('Y', $t) < 2000 || (int) date('Y', $t) > 2100) {
            $fail('La fecha de :attribute no es plausible (debe estar entre 2000 y 2100).');
        }
    }
}
