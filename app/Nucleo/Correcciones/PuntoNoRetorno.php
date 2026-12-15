<?php

namespace App\Nucleo\Correcciones;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Regla editable: "cuando <entidad_estado> esta en <estado bloqueante>, ya no se corrige <entidad_objetivo> (campo o todos)".
 * Estados: activo, inactivo. Nunca se borra.
 */
class PuntoNoRetorno extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'puntos_no_retorno';
    protected string $entidadEstados = 'punto_no_retorno';
    protected $fillable = ['entidad_objetivo', 'entidad_estado', 'estado_bloqueante_id', 'campo', 'descripcion', 'estado_id'];

    public function estadoBloqueante(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'estado_bloqueante_id');
    }
}
