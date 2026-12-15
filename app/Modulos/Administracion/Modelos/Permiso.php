<?php

namespace App\Modulos\Administracion\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una accion concreta permitida sobre un recurso (codigo: modulo.recurso.accion).
 * Estados: activo, inactivo.
 */
class Permiso extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'permisos';
    protected string $entidadEstados = 'permiso';
    protected $fillable = ['modulo_id', 'codigo', 'nombre', 'externo', 'estado_id'];

    protected function casts(): array
    {
        return ['externo' => 'boolean'];
    }

    public function modulo(): BelongsTo
    {
        return $this->belongsTo(Modulo::class, 'modulo_id');
    }
}
