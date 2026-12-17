<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** LINEA DE UNA LIQUIDACION DE BODEGA. Estados: vigente, anulada. */
class SrvLiquidacionLinea extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_servicio_liquidacion_lineas';
    protected string $entidadEstados = 'alm_srv_liq_linea';
    protected $fillable = ['liquidacion_id', 'servicio_tipo', 'descripcion', 'cantidad', 'unidad', 'precio', 'monto', 'almacenaje_dias', 'estado_id', 'origen_id'];
}
