<?php

namespace App\Modulos\Aereo\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * LIQUIDACION AEREA: junta los cargos pendientes de un cliente en un vuelo. Borrador -> emitida -> cobrada, o anulada con motivo.
 * La fecha de emision (`emitida_en`) no cambia nunca; la fecha comercial se edita solo en borrador. Importes con 4 decimales.
 */
class LiquidacionAerea extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'aereo_liquidaciones';
    protected string $entidadEstados = 'aereo_liquidacion';
    protected $fillable = ['numero', 'cliente_id', 'vuelo_id', 'vuelo_numero', 'aerolinea', 'facturar_a_nombre', 'facturar_a_direccion', 'cuenta_numero', 'referencia', 'subtotal', 'impuesto', 'ajuste_clase',
        'ajuste_valor', 'ajuste_monto', 'ajuste_nota', 'redondeo_flete', 'total', 'moneda', 'fecha_comercial', 'vence_el', 'plazo_etiqueta', 'emitida_en', 'enviada_en', 'cobrada_en', 'manual', 'nota',
        'motivo_anulacion', 'reemplaza_a_id', 'estado_id', 'origen_id'];

    /** Conversiones de fechas y banderas. */
    protected function casts(): array
    {
        return ['fecha_comercial' => 'date', 'vence_el' => 'date', 'emitida_en' => 'datetime', 'enviada_en' => 'datetime', 'cobrada_en' => 'datetime', 'manual' => 'boolean'];
    }

    /** Cliente liquidado. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withoutGlobalScopes();
    }

    /** Vuelo de la liquidacion. */
    public function vuelo(): BelongsTo
    {
        return $this->belongsTo(Vuelo::class, 'vuelo_id')->withoutGlobalScopes();
    }

    /** Liquidacion anulada que esta reemplaza. */
    public function reemplazaA(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reemplaza_a_id')->withoutGlobalScopes();
    }

    /** Cargos que la componen. */
    public function cargos(): HasMany
    {
        return $this->hasMany(Cargo::class, 'liquidacion_id');
    }

    /** Liquidaciones posteriores que reemplazan a esta (si fue anulada). */
    public function reemplazos(): HasMany
    {
        return $this->hasMany(self::class, 'reemplaza_a_id');
    }

    /** Notas de credito emitidas contra ella. */
    public function notasCredito(): HasMany
    {
        return $this->hasMany(NotaCreditoAerea::class, 'liquidacion_id');
    }

    /** Cobros registrados. */
    public function cobros(): HasMany
    {
        return $this->hasMany(CobroAereo::class, 'liquidacion_id');
    }

    /** Total cobrado con cobros vigentes. */
    public function cobrado(): float
    {
        return (float) $this->cobros()->whereHas('estado', fn ($e) => $e->where('codigo', 'vigente'))->sum('monto');
    }

    /** AISLAMIENTO POR CLIENTE: la fila lleva su cliente directo. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->where($this->getTable() . '.cliente_id', $clienteId);
    }
}
