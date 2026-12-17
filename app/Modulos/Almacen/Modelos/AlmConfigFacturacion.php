<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** CONFIGURACION DE COBRO DE ALMACEN: logica del ingreso/egreso (solo por volumen o el mayor) y dias libres de almacenaje local y bajo aduana. */
class AlmConfigFacturacion extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_config_facturacion';
    protected string $entidadEstados = 'alm_config_facturacion';
    protected $fillable = ['cliente_id', 'inout_logic', 'free_dias_loc', 'free_dias_bond', 'estado_id', 'origen_id'];
}
