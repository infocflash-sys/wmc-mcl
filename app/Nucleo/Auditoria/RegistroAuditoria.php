<?php

namespace App\Nucleo\Auditoria;

use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;

/**
 * Una fila de la bitacora de auditoria. SOLO SE AGREGA: no se modifica ni se borra.
 * (La base de datos lo refuerza con triggers, por si alguien salta este modelo.)
 */
class RegistroAuditoria extends Model
{
    protected $table = 'auditoria_movimientos';

    /** La tabla no tiene updated_at, solo created_at. */
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = [
        'valores_anteriores' => 'array',
        'valores_nuevos' => 'array',
    ];

    protected static function booted(): void
    {
        // Bloqueo en la aplicacion; el trigger de MariaDB bloquea el SQL directo.
        static::updating(fn () => throw new OperacionNoPermitida('La auditoria es inmutable: no se puede modificar.'));
        static::deleting(fn () => throw new OperacionNoPermitida('La auditoria es inmutable: no se puede borrar.'));
    }
}
