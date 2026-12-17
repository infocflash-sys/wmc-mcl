<?php

namespace App\Modulos\Avianca\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ESCALON de volumen de una tarifa de handling (tarifa menor a mas kilos). Se conserva el dato; no se aplica. */
class TarifaEscalon extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'avi_tarifa_escalones';
    protected string $entidadEstados = 'avi_escalon';
    protected $fillable = ['tarifa_id', 'desde_kg', 'hasta_kg', 'tarifa_kg', 'estado_id', 'origen_id'];


}
