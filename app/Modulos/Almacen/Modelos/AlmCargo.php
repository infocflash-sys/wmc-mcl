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

/** CARGO DE ALMACEN: una linea de cobro por recibo (recepcion) o por despacho. Estados: pendiente (sin liquidar), liquidado, anulado (con motivo). total = cantidad x precio con 4 decimales. */
class AlmCargo extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'alm_cargos';
    protected string $entidadEstados = 'alm_cargo';
    protected $fillable = ['cliente_id', 'recibo_id', 'despacho_id', 'liquidacion_id', 'tarifa_id', 'tarifa_cliente_id', 'evento', 'nombre', 'unidad', 'cantidad', 'precio', 'total', 'moneda', 'cargo_tipo', 'manual', 'descripcion', 'motivo_anulacion', 'estado_id', 'origen_id'];

    /** Conversiones: banderas. */
    protected function casts(): array
    {
        return ['manual' => 'boolean'];
    }

    /** Recibo (WR) del que sale el cargo. */
    public function recibo(): BelongsTo
    {
        return $this->belongsTo(Recibo::class, 'recibo_id')->withoutGlobalScopes();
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
