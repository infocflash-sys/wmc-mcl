<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/**
 * Tipo de booking (ecommerce, simple, mawb, export). Es un dato, no codigo: `requiere_recepcion`
 * indica si sus guias deben pasar por recepcion fisica antes de despacharse. Estados: activo, inactivo.
 */
class TipoBooking extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_tipos_booking';
    protected string $entidadEstados = 'tipo_booking';
    protected $fillable = ['codigo', 'nombre', 'requiere_recepcion', 'estado_id'];

    protected function casts(): array
    {
        return ['requiere_recepcion' => 'boolean'];
    }
}
