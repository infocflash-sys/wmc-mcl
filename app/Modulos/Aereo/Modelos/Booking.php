<?php

namespace App\Modulos\Aereo\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Booking: reserva de un cliente en un vuelo, con una o varias guias.
 * Estados: solicitado -> documentado -> en_proceso -> despachado; cancelado (final).
 *
 * CORRIGE: en la plataforma de referencia `status` valia siempre "submitted" y el estado real estaba en 6
 * banderas. Aqui el estado del booking SE DERIVA de sus guias (la unidad despachable es la guia).
 */
class Booking extends Model
{
    use Auditable, SinBorrado, \App\Nucleo\Concerns\LimitadoPorCliente;

    protected $table = 'aereo_bookings';
    protected string $entidadEstados = 'booking';

    protected $fillable = ['vuelo_id', 'cliente_id', 'tipo_booking_id', 'referencia', 'observaciones', 'estado_id'];

    protected static function booted(): void
    {
        // CORRIGE: la referencia permitia crear bookings sobre vuelos ya cerrados o cancelados.
        static::creating(function (Booking $booking) {
            $vuelo = Vuelo::withoutGlobalScopes()->find($booking->vuelo_id);   // sin filtro de cliente: es una regla del sistema
            if ($vuelo && ! $vuelo->admiteBookings()) {
                throw new OperacionNoPermitida('El vuelo esta cerrado o cancelado: no admite nuevos bookings.');
            }
        });
        static::saved(fn (Booking $b) => static::recalcularCompartido($b));
    }

    /** Mantiene la marca de vuelo compartido: al guardar se recalcula el vuelo del booking (y el anterior si lo cambiaron de vuelo). */
    protected static function recalcularCompartido(Booking $booking): void
    {
        $servicio = app(\App\Modulos\Aereo\Servicios\ServicioVueloCompartido::class);
        $servicio->recalcular($booking->vuelo_id);
        $booking->wasChanged('vuelo_id') && $servicio->recalcular($booking->getOriginal('vuelo_id'));
    }

    /** true si todavia se pueden agregar o recibir guias (no esta cancelado ni despachado). */
    public function admiteGuias(): bool
    {
        return $this->estaEn('solicitado') || $this->estaEn('documentado') || $this->estaEn('en_proceso');
    }

    /**
     * Cancela el booking y, en cascada, sus guias no despachadas (con el mismo motivo).
     * CORRIGE: cancelar dejaba guias activas huerfanas. Si alguna guia ya se despacho, no se puede cancelar.
     *
     * @throws OperacionNoPermitida
     */
    public function cancelar(string $motivo): void
    {
        if ($this->guias()->where('estado_id', Estado::idDe('guia', 'despachada'))->exists()) {
            throw new OperacionNoPermitida('No se puede cancelar el booking: tiene guias ya despachadas (deshaga el despacho primero).');
        }

        DB::transaction(function () use ($motivo) {
            foreach ($this->guias()->where('estado_id', '!=', Estado::idDe('guia', 'cancelada'))->get() as $guia) {
                $guia->cambiarEstado('cancelada', 'Booking cancelado: ' . $motivo);
            }
            $this->cambiarEstado('cancelado', $motivo);
        });
    }

    public function vuelo(): BelongsTo
    {
        return $this->belongsTo(Vuelo::class, 'vuelo_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoBooking::class, 'tipo_booking_id');
    }

    /** Screening (control de seguridad) del booking, si ya se registro. */
    public function screening(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Screening::class, 'booking_id');
    }

    public function guias(): HasMany
    {
        return $this->hasMany(Guia::class, 'booking_id');
    }

    /**
     * Recalcula el estado del booking a partir de sus guias activas (no canceladas):
     *  - alguna guia ya avanzo  => 'en_proceso'
     *  - todas despachadas      => 'despachado'
     *  - ya no estan todas despachadas estando 'despachado' => vuelve a 'en_proceso'
     * Un booking cancelado no se toca.
     */
    public function sincronizarEstadoPorGuias(): void
    {
        if ($this->estaEn('cancelado')) {
            return;
        }

        $activas = $this->guias()->where('estado_id', '!=', Estado::idDe('guia', 'cancelada'))->get();
        if ($activas->isEmpty()) {
            return;
        }

        $despachada = Estado::idDe('guia', 'despachada');
        $pendiente = Estado::idDe('guia', 'pendiente');
        $todasDespachadas = $activas->every(fn ($g) => (int) $g->estado_id === $despachada);
        $algunaAvanzo = $activas->contains(fn ($g) => (int) $g->estado_id !== $pendiente);

        // Si la operacion arranco, el booking pasa a 'en_proceso' (aunque nadie lo marcara como documentado).
        if ($algunaAvanzo && ($this->estaEn('solicitado') || $this->estaEn('documentado'))) {
            $this->cambiarEstado('en_proceso', 'Comenzo la operacion de sus guias');
        }

        if ($todasDespachadas && ! $this->estaEn('despachado')) {
            $this->cambiarEstado('despachado', 'Todas las guias fueron despachadas');
        } elseif (! $todasDespachadas && $this->estaEn('despachado')) {
            $this->cambiarEstado('en_proceso', 'Una guia dejo de estar despachada');
        }
    }

    /** AISLAMIENTO POR CLIENTE (ver LimitadoPorCliente): como se llega desde este modelo hasta el cliente. */
    public function restringirACliente(\Illuminate\Database\Eloquent\Builder $consulta, int $clienteId): void
    {
        $consulta->where('cliente_id', $clienteId);
    }
}
