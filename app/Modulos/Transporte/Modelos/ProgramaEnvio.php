<?php

namespace App\Modulos\Transporte\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ENVIO DEL PROGRAMA AL PROVEEDOR: solicitud del dia siguiente o cambio del mismo dia (con motivo), con la foto de los camiones enviados. */
class ProgramaEnvio extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'trp_programa_envios';
    protected string $entidadEstados = 'trp_programa_envio';
    protected $fillable = ['dia', 'tipo', 'motivo', 'camiones', 'enviado_en', 'estado_id'];

    /** Conversiones de fecha. */
    protected function casts(): array
    {
        return ['dia' => 'date', 'enviado_en' => 'datetime'];
    }

    /** Los camiones tal como se enviaron. */
    public function items(): HasMany
    {
        return $this->hasMany(ProgramaEnvioCamion::class, 'envio_id');
    }
}
