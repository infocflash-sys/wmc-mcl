<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una linea de certificado (AWB + piezas + ULD). Estados: aplicada, duplicada, ignorada_av, sin_coincidencia, error_piezas, awb_invalido, awb_distinto, descartada.
 * Las tres ultimas "abiertas" (sin_coincidencia, error_piezas, awb_invalido) esperan resolucion manual o reintento.
 */
class LineaScreening extends Model
{
    use Auditable, SinBorrado;

    public const ABIERTAS = ['sin_coincidencia', 'error_piezas', 'awb_invalido', 'awb_distinto'];

    protected $table = 'scr_lineas';
    protected string $entidadEstados = 'scr_linea';
    protected $fillable = ['correo_id', 'numero', 'texto_original', 'awb', 'awb_valido', 'uld', 'piezas', 'clave_contenido', 'booking_id', 'metodo', 'sugerencia', 'motivo', 'estado_id'];

    /** El indicador de AWB valido es booleano. */
    protected function casts(): array
    {
        return ['awb_valido' => 'boolean'];
    }

    /** Correo de origen. */
    public function correo(): BelongsTo
    {
        return $this->belongsTo(CorreoScreening::class, 'correo_id');
    }

    /** Booking al que se aplico (si ya se resolvio). */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    /** ¿Espera resolucion? */
    public function abierta(): bool
    {
        return in_array($this->estado->codigo, self::ABIERTAS, true);
    }
}
