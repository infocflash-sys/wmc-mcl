<?php

namespace App\Modulos\Maestros\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/**
 * Aeropuerto con su zona horaria (las horas de un vuelo se interpretan en la zona del aeropuerto).
 * Estados: activo, inactivo.
 */
class Aeropuerto extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aeropuertos';
    protected string $entidadEstados = 'aeropuerto';

    protected $fillable = ['codigo_iata', 'nombre', 'ciudad', 'pais_codigo', 'zona_horaria', 'estado_id'];
}
