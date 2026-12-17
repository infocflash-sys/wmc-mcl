<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** ARCHIVO adjunto a un checklist. Estados: activo -> quitado (con motivo; el archivo fisico no se borra). */
class DocumentoArchivo extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_documento_archivos';
    protected string $entidadEstados = 'alm_documento_archivo';

    protected $fillable = ['documento_id', 'nombre', 'ruta', 'subido_por', 'subido_en', 'motivo_quitado', 'estado_id'];

    /** Conversion de fechas. */
    protected function casts(): array
    {
        return ["subido_en" => "datetime"];
    }
}
