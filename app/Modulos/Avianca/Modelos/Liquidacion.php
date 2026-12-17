<?php

namespace App\Modulos\Avianca\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * LIQUIDACION DE HANDLING (previa a la factura). Estados: borrador (se calcula y se corrige) -> revisada -> emitida (queda fija: es lo
 * que se factura) ; anulada (final, con motivo). Solo el borrador admite cambiar lineas y cargos; despues de revisada se congela.
 * La factura legal la hace el sistema que se conecte a una entidad fiscal: esta liquidacion es su insumo.
 */
class Liquidacion extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'avi_liquidaciones';
    protected string $entidadEstados = 'avi_liquidacion';
    protected $fillable = [
        'numero', 'cliente_id', 'tarifa_id', 'origen_tipo', 'periodo_etiqueta', 'periodo_inicio', 'periodo_fin', 'emitida_el', 'vence_el', 'referencia', 'modo',
        'tarifa_kg', 'kg_total', 'subtotal', 'ajuste', 'ajuste_nota', 'total', 'moneda', 'archivo_detalle', 'motivo_anulacion', 'estado_id', 'origen_id',
    ];

    /** Conversiones: fechas del periodo. */
    protected function casts(): array
    {
        return ['periodo_inicio' => 'date', 'periodo_fin' => 'date', 'emitida_el' => 'date', 'vence_el' => 'date'];
    }

    /** Cliente al que se liquida. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(\App\Modulos\Maestros\Modelos\Cliente::class, 'cliente_id');
    }

    /** Vuelos incluidos. */
    public function vuelos(): HasMany
    {
        return $this->hasMany(LiquidacionVuelo::class, 'liquidacion_id')->orderBy('fecha');
    }

    /** Lineas por guia. */
    public function lineas(): HasMany
    {
        return $this->hasMany(LiquidacionLinea::class, 'liquidacion_id')->orderBy('numero_vuelo')->orderBy('awb_numero');
    }

    /** Cargos manuales. */
    public function cargos(): HasMany
    {
        return $this->hasMany(LiquidacionCargo::class, 'liquidacion_id');
    }

    /** Solo el borrador se puede modificar; lo demas esta congelado. */
    public function exigirBorrador(): void
    {
        if ($this->estado->codigo !== 'borrador') {
            throw new OperacionNoPermitida('La liquidación ya no es un borrador: reabrirla (con motivo) para cambiarla.');
        }
    }

    /** Recalcula kilos, subtotal y total a partir de las lineas y cargos vigentes. */
    public function recalcular(): void
    {
        $lineas = $this->lineas()->whereHas('estado', fn ($e) => $e->where('codigo', 'vigente'))->get();
        $cargos = $this->cargos()->whereHas('estado', fn ($e) => $e->where('codigo', 'vigente'))->get();
        $subtotal = round($lineas->sum('total') + $cargos->sum('total'), 2);
        $this->update(['kg_total' => $lineas->sum('kg_facturable'), 'subtotal' => $subtotal, 'total' => round($subtotal + (float) $this->ajuste, 2)]);
    }
}
