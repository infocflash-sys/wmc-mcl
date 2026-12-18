<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** NOTA DE CREDITO AEREA: corrige el importe de una liquidacion emitida sin anularla (por ejemplo un error de peso). Se anula con motivo, no se borra. */
class NotaCreditoAerea extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_notas_credito';
    protected string $entidadEstados = 'aereo_nota_credito';
    protected $fillable = ['numero', 'liquidacion_id', 'fecha', 'monto', 'motivo', 'tipo', 'aplicada_a', 'motivo_anulacion', 'estado_id', 'origen_id'];

    /** Fecha de emision. */
    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    /** Liquidacion corregida. */
    public function liquidacion(): BelongsTo
    {
        return $this->belongsTo(LiquidacionAerea::class, 'liquidacion_id')->withoutGlobalScopes();
    }
}
