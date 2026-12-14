<?php

namespace App\Modulos\Aereo\Modelos;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Eloquent\Model;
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
    use Auditable, SinBorrado;

    protected $table = 'aereo_bookings';
    protected string $entidadEstados = 'booking';

    protected $fillable = ['vuelo_id', 'cliente_id', 'tipo_booking_id', 'referencia', 'observaciones', 'estado_id'];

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
}
