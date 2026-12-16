<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** ULD cargada en el camion de una orden de entrega (numero y, si existe, la ULD armada). Estados: activa -> inactiva. */
class OrdenEntregaUld extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_orden_entrega_ulds';
    protected string $entidadEstados = 'orden_entrega_uld';

    protected $fillable = ['orden_entrega_id', 'uld_numero', 'uld_id', 'estado_id'];
}
