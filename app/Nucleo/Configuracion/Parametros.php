<?php

namespace App\Nucleo\Configuracion;

use App\Modulos\Administracion\Modelos\Parametro;
use App\Nucleo\Estados\Estado;

/**
 * Lectura de parametros de configuracion desde el codigo:
 *
 *   Parametros::obtener('aereo.factor_max_cobrable', 5)   // -> float 5.0 (o el valor que haya cargado el administrador)
 *
 * Si el parametro no existe o esta inactivo se devuelve su valor por defecto de la base o, en ultimo caso, `$respaldo`.
 * Nunca falla: una configuracion rota no debe tirar la operacion (por eso tambien se atrapa un error de base).
 * Sin cache a proposito: son pocas lecturas y asi un cambio rige al instante en todos los procesos.
 */
class Parametros
{
    public static function obtener(string $clave, mixed $respaldo = null): mixed
    {
        try {
            $p = Parametro::where('clave', $clave)->first();
        } catch (\Throwable) {
            return $respaldo;
        }
        if (! $p) {
            return $respaldo;
        }
        $texto = $p->estado_id === Estado::idDe('parametro', 'activo') ? $p->valor : $p->valor_defecto;

        return self::convertir($p->tipo, $texto);
    }

    /** Convierte el texto guardado al tipo del parametro. */
    public static function convertir(string $tipo, string $texto): mixed
    {
        return match ($tipo) {
            'entero' => (int) $texto,
            'decimal' => (float) $texto,
            'booleano' => in_array(strtolower($texto), ['1', 'true', 'si', 'sí'], true),
            default => $texto,
        };
    }
}
