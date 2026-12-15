<?php

namespace App\Nucleo\Correcciones;

use App\Modulos\Administracion\Modelos\Usuario;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una correccion aplicada a un campo de un registro. SOLO SE AGREGA (modelo + triggers de la base). */
class Correccion extends Model
{
    protected $table = 'correcciones';
    public const UPDATED_AT = null;
    protected $guarded = [];

    protected static function booted(): void
    {
        static::updating(fn () => throw new OperacionNoPermitida('El libro de correcciones es inmutable: no se modifica.'));
        static::deleting(fn () => throw new OperacionNoPermitida('El libro de correcciones es inmutable: no se borra.'));
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /** Correccion que dejo sin efecto a esta (si la hay). */
    public function reversion()
    {
        return static::where('revierte_id', $this->id)->first();
    }
}
