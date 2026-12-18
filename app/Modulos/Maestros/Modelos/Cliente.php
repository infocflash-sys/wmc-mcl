<?php

namespace App\Modulos\Maestros\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/**
 * Cliente comercial (forwarder, consignatario...). Estados: activo, inactivo. Nunca se borra.
 * Las condiciones comerciales propias de cada modulo (tarifas, perfil de facturacion) van en tablas aparte.
 */
class Cliente extends Model
{
    use Auditable, SinBorrado, \App\Nucleo\Concerns\LimitadoPorCliente;

    protected $table = 'clientes';
    protected string $entidadEstados = 'cliente';

    protected $fillable = ['codigo', 'nombre', 'razon_social', 'identificacion_fiscal', 'pais_codigo', 'plazo_pago_dias', 'moneda', 'notas', 'es_prueba', 'estado_id'];

    public function contactos(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ClienteContacto::class);
    }

    /** Embarcadores y consignatarios del cliente. */
    public function partes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ClienteParte::class);
    }

    public function direcciones(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ClienteDireccion::class);
    }

    /** AISLAMIENTO POR CLIENTE (ver LimitadoPorCliente): como se llega desde este modelo hasta el cliente. */
    public function restringirACliente(\Illuminate\Database\Eloquent\Builder $consulta, int $clienteId): void
    {
        $consulta->where('clientes.id', $clienteId);
    }
}
