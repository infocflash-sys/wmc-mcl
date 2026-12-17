<?php

namespace App\Modulos\Avianca\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** VUELO incluido en una liquidacion de handling, con sus kilos. */
class LiquidacionVuelo extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'avi_liquidacion_vuelos';
    protected string $entidadEstados = 'avi_liq_vuelo';
    protected $fillable = ['liquidacion_id', 'vuelo_id', 'numero_vuelo', 'fecha', 'kg_total', 'estado_id', 'origen_id'];

    /** Conversiones: fecha del vuelo. */
    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }


    /** Liquidacion a la que pertenece. */
    public function liquidacion(): BelongsTo
    {
        return $this->belongsTo(Liquidacion::class, 'liquidacion_id');
    }
}
