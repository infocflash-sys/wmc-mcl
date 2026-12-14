<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** Tipo de carga de una recepcion (BUP = llega armada en ULD, LOOSE = suelta). Estados: activo, inactivo. */
class TipoCarga extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_tipos_carga';
    protected string $entidadEstados = 'tipo_carga';
    protected $fillable = ['codigo', 'nombre', 'estado_id'];
}
