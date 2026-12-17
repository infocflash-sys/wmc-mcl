<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** CONTROL de un tipo de documento dentro de un checklist. Estados: pendiente, presente, no_aplica (se puede pasar de uno a otro). */
class DocumentoControl extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_documento_controles';
    protected string $entidadEstados = 'alm_documento_control';

    protected $fillable = ['documento_id', 'tipo_id', 'estado_id'];

    /** Tipo de documento controlado. */
    public function tipo(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(DocumentoTipo::class, "tipo_id");
    }
}
