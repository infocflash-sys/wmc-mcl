<?php

namespace App\Nucleo\Estados;

use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una fila de la linea de tiempo de estados de un elemento. SOLO SE AGREGA.
 * Permite responder "cuando paso a tal estado y quien lo hizo" y medir tiempos entre etapas.
 */
class HistorialEstado extends Model
{
    protected $table = 'historial_estados';

    /** La tabla solo tiene created_at. */
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected static function booted(): void
    {
        // Bloqueo en la aplicacion; el trigger de PostgreSQL bloquea el SQL directo.
        static::updating(fn () => throw new OperacionNoPermitida('El historial de estados es inmutable.'));
        static::deleting(fn () => throw new OperacionNoPermitida('El historial de estados no se puede borrar.'));
    }

    public function estadoAnterior(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'estado_anterior_id');
    }

    public function estadoNuevo(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'estado_nuevo_id');
    }
}
