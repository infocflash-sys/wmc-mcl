<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** FRANJA horaria pedida al proveedor K9 en un dia (puede ser pedido adhoc con quien lo autoriza y el motivo). Estados: activo -> inactivo. */
class K9Bloque extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_k9_bloques';
    protected string $entidadEstados = 'k9_bloque';

    protected $fillable = ['dia_id', 'hora_inicio', 'hora_fin', 'tarifa', 'autoriza', 'motivo', 'paga', 'estado_id'];

    /** Dia al que pertenece. */
    public function dia(): BelongsTo
    {
        return $this->belongsTo(K9Dia::class, 'dia_id');
    }

    /** Horas de la franja (fin - inicio, con decimales). */
    public function horas(): float
    {
        return round((strtotime($this->hora_fin) - strtotime($this->hora_inicio)) / 3600, 2);
    }
}
