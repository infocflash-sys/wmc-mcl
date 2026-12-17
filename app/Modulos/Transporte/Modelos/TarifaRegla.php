<?php

namespace App\Modulos\Transporte\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** VALOR DE UNA TARIFA: una clave (fijo_semanal, loose_kg, minimo_viaje...) con su importe. */
class TarifaRegla extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'trp_tarifa_reglas';
    protected string $entidadEstados = 'trp_tarifa_regla';
    protected $fillable = ['tarifa_id', 'clave', 'valor', 'estado_id', 'origen_id'];

    /** Tarifa a la que pertenece. */
    public function tarifa(): BelongsTo
    {
        return $this->belongsTo(Tarifa::class, 'tarifa_id');
    }
}
