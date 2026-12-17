<?php

namespace App\Modulos\Avianca\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** CARGO MANUAL de una liquidacion (ej. tambores contados aparte). Estados: vigente, anulado. */
class LiquidacionCargo extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'avi_liquidacion_cargos';
    protected string $entidadEstados = 'avi_liq_cargo';
    protected $fillable = ['liquidacion_id', 'descripcion', 'cantidad', 'tarifa', 'total', 'estado_id', 'origen_id'];


}
