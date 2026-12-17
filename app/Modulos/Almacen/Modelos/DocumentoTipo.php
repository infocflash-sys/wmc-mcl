<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** TIPO de documento que se controla en el checklist (factura, packing list, 7512...). */
class DocumentoTipo extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_documento_tipos';
    protected string $entidadEstados = 'alm_documento_tipo';

    protected $fillable = ['codigo', 'nombre', 'orden', 'estado_id'];
}
