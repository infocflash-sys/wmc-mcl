<?php

namespace App\Modulos\Maestros\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Direccion de un cliente (fiscal, comercial, de entrega o de retiro). Estados: activo, inactivo. Nunca se borra. */
class ClienteDireccion extends Model
{
    use Auditable, SinBorrado, \App\Nucleo\Concerns\LimitadoPorCliente;

    public const TIPOS = ['fiscal' => 'Fiscal', 'comercial' => 'Comercial', 'entrega' => 'Entrega', 'retiro' => 'Retiro'];

    protected $table = 'cliente_direcciones';
    protected string $entidadEstados = 'cliente_direccion';
    protected $fillable = ['cliente_id', 'tipo', 'linea1', 'linea2', 'ciudad', 'provincia_estado', 'codigo_postal', 'pais_codigo', 'estado_id'];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /** AISLAMIENTO POR CLIENTE (ver LimitadoPorCliente): como se llega desde este modelo hasta el cliente. */
    public function restringirACliente(\Illuminate\Database\Eloquent\Builder $consulta, int $clienteId): void
    {
        $consulta->where('cliente_id', $clienteId);
    }
}
