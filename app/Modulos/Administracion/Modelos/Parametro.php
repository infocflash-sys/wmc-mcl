<?php

namespace App\Modulos\Administracion\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/**
 * Un parametro de configuracion (clave = 'modulo.nombre'). Estados: activo, inactivo (inactivo => rige el valor por defecto).
 * El valor se guarda como texto y se convierte segun `tipo` (ver App\Nucleo\Configuracion\Parametros).
 */
class Parametro extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'parametros';
    protected string $entidadEstados = 'parametro';
    protected $fillable = ['clave', 'modulo', 'nombre', 'descripcion', 'tipo', 'valor', 'valor_defecto', 'minimo', 'maximo', 'estado_id'];

    /** Reglas de validacion de Laravel para un valor nuevo de este parametro (segun tipo y rango). */
    public function reglasDeValor(): array
    {
        $rango = [];
        if ($this->minimo !== null) {
            $rango[] = 'min:' . (float) $this->minimo;
        }
        if ($this->maximo !== null) {
            $rango[] = 'max:' . (float) $this->maximo;
        }

        return match ($this->tipo) {
            'entero' => ['required', 'integer', ...$rango],
            'decimal' => ['required', 'numeric', ...$rango],
            'booleano' => ['required', 'in:0,1'],
            default => ['required', 'string', 'max:255'],
        };
    }
}
