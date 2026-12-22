<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** VIGENCIA (periodo desde-hasta) de una tarifa de flete, con tarifa y combustible propios. Estados vigente -> anulada (con motivo). */
class FleteTarifaPeriodo extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_flete_periodos';
    protected string $entidadEstados = 'flete_periodo';

    protected $fillable = ['flete_tarifa_id', 'desde', 'hasta', 'tarifa_kg', 'combustible_kg', 'all_in_kg', 'ediciones', 'motivo', 'estado_id'];

    /** Conversion de fechas. */
    protected function casts(): array
    {
        return ['desde' => 'date', 'hasta' => 'date'];
    }

    /** Tarifa de flete a la que pertenece el periodo. */
    public function tarifa(): BelongsTo
    {
        return $this->belongsTo(FleteTarifa::class, 'flete_tarifa_id');
    }
}
