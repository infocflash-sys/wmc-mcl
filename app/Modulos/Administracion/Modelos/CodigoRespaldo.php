<?php

namespace App\Modulos\Administracion\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;

/**
 * Codigo de respaldo del segundo factor (un solo uso, para quien pierde el telefono). Solo se guarda su hash.
 * Estados: disponible, usado. No se borra.
 */
class CodigoRespaldo extends \Illuminate\Database\Eloquent\Model
{
    use Auditable, SinBorrado;

    protected $table = 'usuario_codigos_respaldo';
    protected string $entidadEstados = 'codigo_respaldo';
    protected $fillable = ['usuario_id', 'codigo_hash', 'usado_en', 'estado_id'];

    /** El hash nunca se escribe en la auditoria. */
    protected array $auditoriaEnmascarar = ['codigo_hash'];
}
