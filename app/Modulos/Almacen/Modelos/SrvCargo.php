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

/** CARGO DE SERVICIOS DE BODEGA por orden. Estados: pendiente, liquidado, pagado, anulado (con motivo). monto = max(cantidad x precio, minimo del servicio). */
class SrvCargo extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'alm_servicio_cargos';
    protected string $entidadEstados = 'alm_srv_cargo';
    protected $fillable = ['orden_id', 'cliente_id', 'tarifa_id', 'liquidacion_id', 'servicio_tipo', 'descripcion', 'detalle', 'unidad', 'cantidad', 'precio', 'monto', 'moneda', 'manual', 'awb_numero', 'po_numero', 'almacenaje_dias', 'motivo_anulacion', 'estado_id', 'origen_id'];

    /** Conversiones: banderas. */
    protected function casts(): array
    {
        return ['manual' => 'boolean'];
    }

    /** Orden de servicio del cargo. */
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
