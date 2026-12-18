<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** COBRO DE UNA LIQUIDACION AEREA (cobranza que la referencia no tiene): importe, medio y referencia. Se anula con motivo, no se borra. */
class CobroAereo extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_cobros';
    protected string $entidadEstados = 'aereo_cobro';
    protected $fillable = ['liquidacion_id', 'recibo_id', 'fecha', 'monto', 'medio', 'referencia', 'motivo_anulacion', 'estado_id', 'origen_id'];

    /** Fecha del cobro. */
    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    /** Liquidacion que se cobra. */
    public function liquidacion(): BelongsTo
    {
        return $this->belongsTo(LiquidacionAerea::class, 'liquidacion_id')->withoutGlobalScopes();
    }
}
