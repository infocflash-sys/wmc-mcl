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

/** PRECIO PROPIO DE UN CLIENTE para un concepto del tarifario de almacen (tiene prioridad sobre el precio de lista) o concepto propio del cliente. */
class AlmTarifaCliente extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'alm_tarifas_cliente';
    protected string $entidadEstados = 'alm_tarifa_cliente';
    protected $fillable = ['cliente_id', 'tarifa_id', 'nombre', 'evento', 'unidad', 'precio', 'cargo_tipo', 'observaciones', 'personalizada', 'estado_id', 'origen_id'];

    /** Concepto del tarifario al que reemplaza el precio. */
    public function tarifa(): BelongsTo
    {
        return $this->belongsTo(AlmTarifa::class, 'tarifa_id');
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
