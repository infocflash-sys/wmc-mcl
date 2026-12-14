<?php

namespace App\Modulos\Maestros\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/**
 * Aerolinea. Su prefijo de 3 digitos abre los numeros de guia aerea (AWB). Estados: activo, inactivo.
 */
class Aerolinea extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aerolineas';
    protected string $entidadEstados = 'aerolinea';

    protected $fillable = ['codigo_iata', 'prefijo_awb', 'nombre', 'estado_id'];
}
