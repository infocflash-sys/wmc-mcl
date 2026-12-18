<?php

namespace App\Modulos\Aereo\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * CARGO de liquidacion previa: lo que se le cobrara a un cliente por una guia despachada y un concepto del tarifario.
 * Estados: pendiente (espera factura) -> facturado | descartado (final, con motivo). Nunca se borra.
 */
class Cargo extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'aereo_cargos';
    protected string $entidadEstados = 'cargo';

    protected $fillable = [
        'cliente_id', 'booking_id', 'guia_id', 'vuelo_id', 'concepto_id', 'tarifa_cliente_id', 'unidad', 'cantidad', 'tarifa', 'minimo_aplicado',
        'origen', 'referencia', 'tarifa_original', 'ajuste_motivo', 'ajustado_en', 'minimo_exonerado', 'minimo_exonerado_motivo', 'factura_origen_id', 'liquidacion_id', 'origen_id', 'nombre_cargo', 'componentes', 'monto', 'moneda', 'peso_bruto_kg', 'peso_cobrable_kg', 'base_peso', 'despachado_en', 'es_activo', 'motivo_descarte', 'estado_id',
    ];

    /** Conversiones: fecha de despacho como fecha y dinero con sus decimales. */
    protected function casts(): array
    {
        return ['despachado_en' => 'datetime', 'monto' => 'decimal:2', 'tarifa' => 'decimal:4', 'cantidad' => 'decimal:3'];
    }

    /** Cliente al que se le cobra. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withoutGlobalScopes();
    }

    /** Guia que origino el cargo. */
    public function guia(): BelongsTo
    {
        return $this->belongsTo(Guia::class, 'guia_id')->withoutGlobalScopes();
    }

    /** Vuelo en el que viajo. */
    public function vuelo(): BelongsTo
    {
        return $this->belongsTo(Vuelo::class, 'vuelo_id');
    }

    /** Concepto del tarifario. */
    public function concepto(): BelongsTo
    {
        return $this->belongsTo(TarifaConcepto::class, 'concepto_id');
    }

    /** AISLAMIENTO POR CLIENTE: el cargo lleva su cliente directo. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->where($this->getTable() . '.cliente_id', $clienteId);
    }
}
