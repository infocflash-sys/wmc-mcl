<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** LINEA por SKU de un recibo de almacen (para clientes que controlan unidades). Estados: activa -> inactiva. */
class ReciboSkuLinea extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_recibo_sku_lineas';
    protected string $entidadEstados = 'alm_recibo_sku_linea';

    protected $fillable = ['recibo_id', 'sku', 'vin', 'case_pack', 'cantidad_recibida', 'estado_id'];
}
