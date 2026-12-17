<?php

namespace App\Modulos\Avianca\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** LINEA de liquidacion: una guia con sus kilos facturables y su total. Estados: vigente, excluida (solo en borrador). */
class LiquidacionLinea extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'avi_liquidacion_lineas';
    protected string $entidadEstados = 'avi_liq_linea';
    protected $fillable = ['liquidacion_id', 'numero_vuelo', 'awb_numero', 'fecha', 'kg_bruto', 'kg_facturable', 'piezas', 'tarifa_kg', 'total', 'estado_id', 'origen_id'];


}
