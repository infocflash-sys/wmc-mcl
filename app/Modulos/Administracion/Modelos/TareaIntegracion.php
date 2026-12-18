<?php

namespace App\Modulos\Administracion\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/*
 * Tarea de integracion con problemas (ver migracion de `integracion_cola`). Estados: reintentando -> resuelta | manual (agotó intentos) ->
 * resuelta | descartada (con motivo). Nunca se borra.
 */
class TareaIntegracion extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'integracion_cola';
    protected string $entidadEstados = 'integracion_tarea';
    protected $fillable = ['integracion', 'referencia', 'ultimo_error', 'intentos', 'max_intentos', 'proximo_intento_en', 'motivo_resolucion', 'estado_id'];

    /** Fechas como fecha-hora. */
    protected function casts(): array
    {
        return ['proximo_intento_en' => 'datetime'];
    }
}
