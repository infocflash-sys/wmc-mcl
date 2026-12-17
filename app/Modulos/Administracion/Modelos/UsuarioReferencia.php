<?php

namespace App\Modulos\Administracion\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** LO QUE TRAIA EL USUARIO EN MCL: rol original, modulos, rol de Avianca y proveedor. Sin claves. Una fila por usuario migrado. */
class UsuarioReferencia extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'usuarios_referencia';
    protected string $entidadEstados = 'registro_replica';
    protected $fillable = ['usuario_id', 'rol_origen', 'modulos', 'av_rol', 'cliente_origen_id', 'proveedor_origen_id', 'debe_cambiar_clave_origen', 'observacion', 'estado_id', 'origen_id'];

    /** Usuario de esta plataforma al que corresponde. */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
