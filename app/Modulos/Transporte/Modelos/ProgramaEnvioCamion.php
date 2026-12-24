<?php

namespace App\Modulos\Transporte\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** UN CAMION DE LA FOTO DE UN ENVIO: lo que se le pidio al proveedor en ese momento (contra esto se compara un cambio posterior). */
class ProgramaEnvioCamion extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'trp_programa_envio_camiones';
    protected string $entidadEstados = 'trp_programa_envio_camion';
    protected $fillable = ['envio_id', 'hora', 'equipo', 'proveedor_id', 'estado_id'];
}
