<?php

namespace App\Nucleo\Seguridad;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Politica de claves: minimo 10 caracteres, al menos 3 de 4 tipos (minuscula, mayuscula, numero, simbolo),
 * sin repeticiones triviales, sin palabras tipicas y sin contener la parte local del correo del usuario.
 */
class ReglaClaveSegura implements ValidationRule
{
    /** Fragmentos que vuelven debil una clave aunque cumpla el largo. */
    private const PROHIBIDAS = ['password', 'contrasena', 'contraseña', '123456', 'qwerty', 'abcdef', 'admin123', 'wmsmcl', 'letmein', 'welcome'];

    public function __construct(private readonly ?string $email = null)
    {
    }

    /**
     * Aplica la politica de claves: 3 de 4 tipos de caracter, sin repeticiones, sin palabras comunes y
     * sin el nombre de usuario del correo.
     */
    public function validate(string $attribute, mixed $valor, Closure $fallar): void
    {
        $clave = (string) $valor;
        $minusculas = mb_strtolower($clave);

        $tipos = (int) preg_match('/\p{Ll}/u', $clave) + (int) preg_match('/\p{Lu}/u', $clave)
            + (int) preg_match('/\d/', $clave) + (int) preg_match('/[^\p{L}\d]/u', $clave);
        if ($tipos < 3) {
            $fallar('La clave debe combinar al menos 3 de estos tipos: minúsculas, mayúsculas, números y símbolos.');

            return;
        }
        if (preg_match('/(.)\1{3,}/u', $clave)) {
            $fallar('La clave no puede repetir el mismo carácter 4 veces seguidas.');

            return;
        }
        foreach (self::PROHIBIDAS as $palabra) {
            if (str_contains($minusculas, $palabra)) {
                $fallar('La clave contiene una secuencia demasiado común. Elija otra.');

                return;
            }
        }
        $local = $this->email ? mb_strtolower(explode('@', $this->email)[0]) : '';
        if (mb_strlen($local) >= 4 && str_contains($minusculas, $local)) {
            $fallar('La clave no puede contener su nombre de usuario.');
        }
    }
}
