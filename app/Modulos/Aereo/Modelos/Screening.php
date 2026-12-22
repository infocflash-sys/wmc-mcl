<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Documentos\TieneDocumentos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SCREENING de un booking: control de seguridad previo al vuelo. Estados pendiente -> parcial -> completo; volver atras o marcar
 * error exige motivo. Las piezas verificadas nunca pueden superar el total del booking.
 */
class Screening extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente, TieneDocumentos;

    protected $table = 'aereo_screenings';
    protected string $entidadEstados = 'screening';

    protected $fillable = ['booking_id', 'piezas_total', 'piezas_verificadas', 'revisado_en', 'mawb', 'awb', 'uld', 'piezas_revisadas', 'equipo_screening', 'representante_mcl', 'estado_id'];

    /** Conversion: la hora de revision es fecha-hora. */
    protected function casts(): array
    {
        return ['revisado_en' => 'datetime'];
    }

    /** Avance de cada AWB del booking. */
    public function awbs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ScreeningAwb::class, 'screening_id')->orderBy('awb');
    }

    /** Booking controlado. */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    /** Porcentaje de piezas verificadas sobre el total (0 si no hay total). */
    public function avance(): int
    {
        return $this->piezas_total > 0 ? (int) min(100, round($this->piezas_verificadas * 100 / $this->piezas_total)) : 0;
    }

    /** AISLAMIENTO POR CLIENTE: se llega al cliente por el booking. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->whereHas('booking', fn ($b) => $b->withoutGlobalScopes()->where('cliente_id', $clienteId));
    }
}
