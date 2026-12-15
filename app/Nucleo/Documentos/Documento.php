<?php

namespace App\Nucleo\Documentos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Una VERSION de un documento de un elemento (foto de un hold, CCSP, HAWB...). Cada subida crea una fila nueva;
 * la anterior pasa a "reemplazado" y se conserva (regla del proyecto: nunca se borra, se cambia de estado).
 * Estados: vigente -> reemplazado.
 */
class Documento extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'documentos';
    protected string $entidadEstados = 'documento';

    protected $fillable = ['documentable_type', 'documentable_id', 'tipo', 'version', 'nombre_original', 'ruta', 'mime', 'tamano_bytes', 'hash_sha256', 'estado_id'];

    /** Elemento dueno del documento (hold, guia...). Respeta el aislamiento por cliente del dueno. */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }
}
