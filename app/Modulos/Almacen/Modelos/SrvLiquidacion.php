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

/** LIQUIDACION DE SERVICIOS DE BODEGA (en la referencia, 'factura WS-INV-n'). Estados: borrador, emitida, pagada (hay cobro), anulada (con motivo). */
class SrvLiquidacion extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'alm_servicio_liquidaciones';
    protected string $entidadEstados = 'alm_srv_liquidacion';
    protected $fillable = ['numero', 'orden_id', 'cliente_id', 'referencia', 'awb_numero', 'po_numero', 'subtotal', 'descuento', 'total', 'moneda', 'plazo_etiqueta', 'plazo_dias', 'emitida_el', 'vence_el', 'pagada_el', 'motivo_anulacion', 'estado_id', 'origen_id'];

    /** Conversiones: fechas. */
    protected function casts(): array
    {
        return ['emitida_el' => 'date', 'vence_el' => 'date', 'pagada_el' => 'date'];
    }

    /** Lineas de la liquidacion. */
    public function lineas(): HasMany
    {
        return $this->hasMany(SrvLiquidacionLinea::class, 'liquidacion_id')->orderBy('id');
    }

    /** Orden de servicio liquidada. */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(ServicioOrden::class, 'orden_id')->withoutGlobalScopes();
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
