<?php

namespace App\Modulos\Almacen\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Concerns\LimitadoPorCliente;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** LIQUIDACION DE ALMACEN por despacho (en la referencia, 'factura MCL-n'). Estados: borrador, emitida, anulada (con motivo). Es el insumo de la factura legal. */
class AlmLiquidacion extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'alm_liquidaciones';
    protected string $entidadEstados = 'alm_liquidacion';
    protected $fillable = ['numero', 'despacho_id', 'cliente_id', 'booking_numero', 'contenedor_numero', 'referencia', 'origen_tipo', 'subtotal', 'ajuste_monto', 'descuento_monto', 'impuesto', 'total', 'moneda', 'plazo_dias', 'emitida_el', 'vence_el', 'motivo_anulacion', 'estado_id', 'origen_id'];

    /** Conversiones: fechas. */
    protected function casts(): array
    {
        return ['emitida_el' => 'date', 'vence_el' => 'date'];
    }

    /** Cargos incluidos de forma explicita en esta liquidacion. */
    public function cargos(): HasMany
    {
        return $this->hasMany(AlmCargo::class, 'liquidacion_id');
    }

    /** Cliente al que pertenece la fila. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withoutGlobalScopes();
    }

    /** AISLAMIENTO POR CLIENTE: la fila lleva su cliente directo. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->where($this->getTable() . '.cliente_id', $clienteId);
    }
}
