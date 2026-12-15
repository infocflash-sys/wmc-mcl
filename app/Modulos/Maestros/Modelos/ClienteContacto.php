<?php

namespace App\Modulos\Maestros\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Persona de contacto de un cliente. Estados: activo, inactivo. Nunca se borra. */
class ClienteContacto extends Model
{
    use Auditable, SinBorrado, \App\Nucleo\Concerns\LimitadoPorCliente;

    public const TIPOS = ['comercial' => 'Comercial', 'operaciones' => 'Operaciones', 'facturacion' => 'Facturación', 'cobranzas' => 'Cobranzas', 'otro' => 'Otro'];

    protected $table = 'cliente_contactos';
    protected string $entidadEstados = 'cliente_contacto';
    protected $fillable = ['cliente_id', 'nombre', 'cargo', 'tipo', 'email', 'telefono', 'es_principal', 'estado_id'];

    protected function casts(): array
    {
        return ['es_principal' => 'boolean'];
    }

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
