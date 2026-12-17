<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** HISTORIAL importado de MCL (quien hizo que sobre el checklist). Lo nuevo queda en la auditoria general. */
class DocumentoHistorial extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_documento_historial';
    protected string $entidadEstados = 'alm_documento_historial';

    protected $fillable = ['documento_id', 'wr_numero', 'po_numero', 'accion', 'detalle', 'usuario', 'ocurrio_en', 'estado_id'];

    /** Conversion de fechas. */
    protected function casts(): array
    {
        return ["ocurrio_en" => "datetime"];
    }
}
