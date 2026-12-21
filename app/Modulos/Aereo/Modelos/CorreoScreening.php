<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Correo con certificado de screening recibido (uno por mensaje). Estados: recibido, procesado, con_pendientes, sin_awb. No se borra. */
class CorreoScreening extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'scr_correos';
    protected string $entidadEstados = 'scr_correo';
    protected $fillable = ['mensaje_id', 'remitente', 'asunto', 'recibido_en', 'cuerpo', 'formato', 'operador', 'representante_mcl', 'revisado_en', 'detalle', 'estado_id'];

    /** Fechas del correo y de la revision. */
    protected function casts(): array
    {
        return ['recibido_en' => 'datetime', 'revisado_en' => 'datetime'];
    }

    /** Lineas (AWB) extraidas del cuerpo. */
    public function lineas(): HasMany
    {
        return $this->hasMany(LineaScreening::class, 'correo_id')->orderBy('numero');
    }
}
