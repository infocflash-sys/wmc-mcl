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

/** EXCEPCION DE PRECIO/MINIMO de un cliente para un concepto de servicios de bodega (prioridad sobre el precio de lista). */
class SrvTarifaCliente extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'alm_servicio_tarifas_cliente';
    protected string $entidadEstados = 'alm_srv_tarifa_cliente';
    protected $fillable = ['cliente_id', 'tarifa_id', 'precio', 'minimo_cargo', 'estado_id', 'origen_id'];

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
