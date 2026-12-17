<?php

namespace App\Modulos\Transporte\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** TARIFA DE PROVEEDOR con vigencia: modo semanal (fijo por semana + camiones) o por viaje (por kg, por BUP/PMC con minimo). Los valores van en TarifaRegla. */
class Tarifa extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'trp_tarifas';
    protected string $entidadEstados = 'trp_tarifa';
    protected $fillable = ['proveedor_id', 'codigo', 'modo', 'vigente_desde', 'vigente_hasta', 'nota', 'estado_id', 'origen_id'];

    /** Fechas de vigencia. */
    protected function casts(): array
    {
        return ['vigente_desde' => 'date', 'vigente_hasta' => 'date'];
    }

    /** Proveedor de transporte. */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
    /** Valores de la tarifa (clave/valor). */
    public function reglas(): HasMany
    {
        return $this->hasMany(TarifaRegla::class, 'tarifa_id');
    }
}
