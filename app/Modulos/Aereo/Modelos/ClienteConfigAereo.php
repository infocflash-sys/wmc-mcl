<?php

namespace App\Modulos\Aereo\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Configuracion de un cliente para el modulo aereo (una fila por cliente). Estados: activo, inactivo. */
class ClienteConfigAereo extends Model
{
    use Auditable, SinBorrado, \App\Nucleo\Concerns\LimitadoPorCliente;

    public const MODOS_SCREENING = ['ninguno' => 'Sin screening de MCL', 'mcl_completo' => 'MCL hace el screening completo', 'mcl_agente' => 'MCL como agente (el cliente lo gestiona)'];

    protected $table = 'aereo_clientes_config';
    protected string $entidadEstados = 'cliente_config_aereo';
    protected $fillable = ['cliente_id', 'tipo_booking_defecto_id', 'modo_screening', 'transporte_habilitado', 'solo_pedido_retiro', 'estado_id'];

    protected function casts(): array
    {
        return ['transporte_habilitado' => 'boolean', 'solo_pedido_retiro' => 'boolean'];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function tipoBookingDefecto(): BelongsTo
    {
        return $this->belongsTo(TipoBooking::class, 'tipo_booking_defecto_id');
    }

    /** AISLAMIENTO POR CLIENTE (ver LimitadoPorCliente): como se llega desde este modelo hasta el cliente. */
    public function restringirACliente(\Illuminate\Database\Eloquent\Builder $consulta, int $clienteId): void
    {
        $consulta->where('cliente_id', $clienteId);
    }
}
