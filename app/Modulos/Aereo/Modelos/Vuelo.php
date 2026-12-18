<?php

namespace App\Modulos\Aereo\Modelos;

use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Vuelo de una aerolinea.
 * Estados: borrador -> abierto -> en_proceso -> cerrado -> (reabierto -> cerrado); cancelado (final).
 *
 * CORRIGE un defecto de la plataforma de referencia: alli el vuelo se marcaba "despachado" sin que eso
 * propagara el despacho a las guias (915 guias quedaban sin despachar en vuelos cerrados). Aqui un vuelo
 * NO se puede cerrar mientras queden guias activas sin despachar.
 */
class Vuelo extends Model
{
    use Auditable, SinBorrado, \App\Nucleo\Concerns\LimitadoPorCliente;

    protected $table = 'aereo_vuelos';
    protected string $entidadEstados = 'vuelo';

    protected $fillable = [
        'aerolinea_id', 'numero_vuelo', 'origen_aeropuerto_id', 'destino_aeropuerto_id',
        'salida_programada', 'corte_documentos', 'compartido', 'estado_id',
    ];

    protected function casts(): array
    {
        return ['salida_programada' => 'datetime', 'corte_documentos' => 'datetime', 'compartido' => 'boolean'];
    }

    /** true si el vuelo admite operacion (despachos): abierto, en proceso o reabierto. */
    public function estaOperativo(): bool
    {
        return $this->estaEn('abierto') || $this->estaEn('en_proceso') || $this->estaEn('reabierto');
    }

    /** true si todavia se pueden cargar bookings (el borrador incluido: se va armando antes de abrir). */
    public function admiteBookings(): bool
    {
        return $this->estaEn('borrador') || $this->estaOperativo();
    }

    /** Salida programada en la hora LOCAL del aeropuerto de origen (en la base siempre es UTC). */
    public function salidaLocal(): ?\Illuminate\Support\Carbon
    {
        return $this->salida_programada?->copy()->setTimezone($this->origen?->zona_horaria ?: 'UTC');
    }

    /** Corte de documentos en hora local del aeropuerto de origen. */
    public function corteLocal(): ?\Illuminate\Support\Carbon
    {
        return $this->corte_documentos?->copy()->setTimezone($this->origen?->zona_horaria ?: 'UTC');
    }

    /** true si el corte de documentos ya paso y el vuelo todavia admite bookings (alerta del panel). */
    public function corteVencido(): bool
    {
        return $this->corte_documentos !== null && $this->corte_documentos->isPast() && $this->admiteBookings();
    }

    public function aerolinea(): BelongsTo
    {
        return $this->belongsTo(Aerolinea::class, 'aerolinea_id');
    }

    public function origen(): BelongsTo
    {
        return $this->belongsTo(Aeropuerto::class, 'origen_aeropuerto_id');
    }

    public function destino(): BelongsTo
    {
        return $this->belongsTo(Aeropuerto::class, 'destino_aeropuerto_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'vuelo_id');
    }

    /** Guias activas del vuelo (de bookings no cancelados) que todavia no se despacharon. */
    public function guiasSinDespachar(): Collection
    {
        return Guia::query()
            ->whereHas('booking', fn ($q) => $q->where('vuelo_id', $this->id)
                ->where('estado_id', '!=', Estado::idDe('booking', 'cancelado')))
            ->whereNotIn('estado_id', [Estado::idDe('guia', 'despachada'), Estado::idDe('guia', 'cancelada')])
            ->get();
    }

    /**
     * Cierra el vuelo (despacho administrativo). Falla si quedan guias sin despachar:
     * hay que despacharlas o cancelarlas antes, no se dejan "colgadas".
     *
     * @throws OperacionNoPermitida si hay guias pendientes
     */
    public function cerrar(?string $motivo = null): void
    {
        $pendientes = $this->guiasSinDespachar();

        if ($pendientes->isNotEmpty()) {
            $lista = $pendientes->take(10)->pluck('awb_normalizado')->implode(', ');
            throw new OperacionNoPermitida(
                "No se puede cerrar el vuelo: {$pendientes->count()} guia(s) sin despachar ({$lista})."
            );
        }

        // Defecto #9 de la referencia (743 ULD abiertas en vuelos despachados): una ULD abierta con carga impide cerrar el vuelo; se cierra o se vacia antes.
        $ulds = Uld::where('vuelo_id', $this->id)->whereHas('estado', fn ($e) => $e->where('codigo', 'abierta'))->whereHas('cargas')->pluck('numero');
        if ($ulds->isNotEmpty()) {
            throw new OperacionNoPermitida('No se puede cerrar el vuelo: ' . $ulds->count() . ' ULD abierta(s) con carga (' . $ulds->take(10)->implode(', ') . '). Ciérrelas o vacíelas antes.');
        }

        $this->cambiarEstado('cerrado', $motivo);
    }

    /** Reabre un vuelo cerrado (exige motivo; queda en el historial). */
    public function reabrir(string $motivo): void
    {
        $this->cambiarEstado('reabierto', $motivo);
    }

    /** AISLAMIENTO POR CLIENTE (ver LimitadoPorCliente): como se llega desde este modelo hasta el cliente. */
    public function restringirACliente(\Illuminate\Database\Eloquent\Builder $consulta, int $clienteId): void
    {
        $consulta->whereHas('bookings', fn ($b) => $b->withoutGlobalScopes()->where('cliente_id', $clienteId));
    }
}
