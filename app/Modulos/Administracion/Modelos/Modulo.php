<?php

namespace App\Modulos\Administracion\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/**
 * Un modulo del sistema (administracion, aereo, maritimo, almacen).
 * Estados: activo, planificado, inactivo.
 */
class Modulo extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'modulos';
    protected string $entidadEstados = 'modulo';
    protected $fillable = ['codigo', 'nombre', 'estado_id'];
}
