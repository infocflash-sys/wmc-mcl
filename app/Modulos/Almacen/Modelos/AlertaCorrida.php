<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Corrida del proceso de alertas de almacenaje (ensayo o real) con su resultado. */
class AlertaCorrida extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_alerta_corridas';
    protected string $entidadEstados = 'alm_alerta_corrida';
    protected $fillable = ['solicitada_en', 'solicitada_por', 'ensayo', 'modo_prueba', 'alertas_cantidad', 'terminada_en', 'error', 'estado_id'];

    /** Conversiones de tipos. */
    protected function casts(): array
    {
        return ['solicitada_en' => 'datetime', 'terminada_en' => 'datetime', 'ensayo' => 'boolean', 'modo_prueba' => 'boolean'];
    }
}
