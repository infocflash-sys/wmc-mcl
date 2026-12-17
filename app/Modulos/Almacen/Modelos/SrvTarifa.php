<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** CONCEPTO DEL TARIFARIO DE SERVICIOS DE BODEGA, con cargo minimo. Estados: activa, inactiva. */
class SrvTarifa extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_servicio_tarifas';
    protected string $entidadEstados = 'alm_srv_tarifa';
    protected $fillable = ['nombre', 'evento', 'servicio_tipo', 'modo_carga', 'unidad', 'precio', 'moneda', 'minimo_cargo', 'free_dias', 'overage_precio', 'cycle_dias', 'recargo_parada_extra', 'observaciones', 'orden', 'estado_id', 'origen_id'];
}
