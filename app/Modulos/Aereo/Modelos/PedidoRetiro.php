<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Documentos\TieneDocumentos;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PEDIDO DE RETIRO del cliente dentro de un booking: pide que MCL retire su carga en la aerolinea/handler. Estados: solicitado ->
 * procesado (enlazado a una orden PU); cancelar o reabrir con motivo. Solo se edita mientras esta solicitado.
 */
class PedidoRetiro extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente, TieneDocumentos;

    protected $table = 'aereo_pedidos_retiro';
    protected string $entidadEstados = 'pedido_retiro';

    protected $fillable = ['booking_id', 'aerolinea_texto', 'ubicacion_retiro', 'contacto', 'telefono', 'listo_desde', 'ultimo_dia_libre', 'notas', 'retiro_id', 'procesado_en', 'estado_id'];

    /** Conversiones: fechas y hora de proceso. */
    protected function casts(): array
    {
        return ['listo_desde' => 'date', 'ultimo_dia_libre' => 'date', 'procesado_en' => 'datetime'];
    }

    /** Booking al que pertenece. */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    /** Orden de retiro (PU) que lo atiende, si ya se proceso. */
    public function retiro(): BelongsTo
    {
        return $this->belongsTo(Retiro::class, 'retiro_id');
    }

    /** Solo se edita mientras esta solicitado. */
    public function esEditable(): bool
    {
        return $this->estaEn('solicitado');
    }

    /** Dias que faltan para el ultimo dia libre (negativo si ya paso); null si no se informo. */
    public function diasParaUltimoDiaLibre(): ?int
    {
        return $this->ultimo_dia_libre ? (int) now()->startOfDay()->diffInDays($this->ultimo_dia_libre, false) : null;
    }

    /** Marca el pedido como procesado, opcionalmente enlazado a una orden PU. */
    public function procesar(?int $retiroId): void
    {
        if ($retiroId !== null && ! Retiro::whereKey($retiroId)->exists()) {
            throw new OperacionNoPermitida('La orden de retiro indicada no existe.');
        }
        $this->retiro_id = $retiroId;
        $this->procesado_en = now();
        $this->cambiarEstado('procesado', 'Pedido procesado');
    }

    /** AISLAMIENTO POR CLIENTE: se llega al cliente por el booking. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->whereHas('booking', fn ($b) => $b->withoutGlobalScopes()->where('cliente_id', $clienteId));
    }
}
