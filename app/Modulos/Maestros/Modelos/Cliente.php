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
    use Auditable, SinBorrado;

    protected $table = 'clientes';
    protected string $entidadEstados = 'cliente';

    protected $fillable = ['codigo', 'nombre', 'razon_social', 'identificacion_fiscal', 'pais_codigo', 'plazo_pago_dias', 'moneda', 'notas', 'estado_id'];

    public function contactos(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ClienteContacto::class);
    }

    public function direcciones(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ClienteDireccion::class);
    }
}
