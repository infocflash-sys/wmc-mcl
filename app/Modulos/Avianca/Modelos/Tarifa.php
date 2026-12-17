<?php

namespace App\Modulos\Avianca\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** TARIFA de handling por kg con vigencia. Estados: vigente, reemplazada. El modo escalonado no se aplica (sin confirmar en la referencia). */
class Tarifa extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'avi_tarifas';
    protected string $entidadEstados = 'avi_tarifa';
    protected $fillable = ['cliente_id', 'modo', 'tarifa_kg', 'moneda', 'plazo_dias', 'plazo_etiqueta', 'direccion_facturacion', 'identificacion_fiscal', 'vigente_desde', 'vigente_hasta', 'estado_id', 'origen_id'];

    /** Conversiones: vigencia. */
    protected function casts(): array
    {
        return ['vigente_desde' => 'date', 'vigente_hasta' => 'date'];
    }

    /** Escalones por volumen del periodo (guardados, sin aplicar). */
    public function escalones(): HasMany
    {
        return $this->hasMany(TarifaEscalon::class, 'tarifa_id')->orderBy('desde_kg');
    }

    /** Cliente que paga. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(\App\Modulos\Maestros\Modelos\Cliente::class, 'cliente_id');
    }
}
