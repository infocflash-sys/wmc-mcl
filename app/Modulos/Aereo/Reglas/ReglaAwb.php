<?php

namespace App\Modulos\Aereo\Reglas;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valida una guia aerea (AWB) como en el estandar IATA:
 *  - 11 digitos (se aceptan con guion: "134-12345675");
 *  - el prefijo (3 primeros) debe ser el de la aerolinea del vuelo, si se conoce;
 *  - el ultimo digito es verificador: los 7 digitos de la serie divididos por 7, el resto debe coincidir.
 *
 * CORRIGE: la plataforma de referencia aceptaba cualquier texto como AWB.
 */
class ReglaAwb implements ValidationRule
{
    /** @param string|null $prefijoEsperado prefijo de la aerolinea (3 digitos) o null para no exigirlo */
    public function __construct(private ?string $prefijoEsperado = null)
    {
    }

    /** Comprueba el largo (11 digitos), el prefijo de la aerolinea y el digito verificador (modulo 7) del AWB. */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $awb = preg_replace('/\D/', '', (string) $value);

        if (strlen($awb) !== 11) {
            $fail('El AWB debe tener 11 digitos (3 de prefijo + 8 de serie).');

            return;
        }
        if ($this->prefijoEsperado && substr($awb, 0, 3) !== $this->prefijoEsperado) {
            $fail("El prefijo del AWB debe ser {$this->prefijoEsperado} (el de la aerolinea del vuelo).");

            return;
        }
        if ((int) substr($awb, 3, 7) % 7 !== (int) substr($awb, 10, 1)) {
            $fail('El digito verificador del AWB no es correcto.');
        }
    }
}
