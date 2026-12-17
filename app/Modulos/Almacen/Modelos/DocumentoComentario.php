<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** COMENTARIO de un checklist. Estados: activo -> quitado (con motivo). */
class DocumentoComentario extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_documento_comentarios';
    protected string $entidadEstados = 'alm_documento_comentario';

    protected $fillable = ['documento_id', 'texto', 'autor', 'comentado_en', 'motivo_quitado', 'estado_id'];

    /** Conversion de fechas. */
    protected function casts(): array
    {
        return ["comentado_en" => "datetime"];
    }
}
