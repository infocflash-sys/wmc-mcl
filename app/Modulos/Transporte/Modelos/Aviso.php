<?php

namespace App\Modulos\Transporte\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** AVISO DEL PROGRAMA DE CAMIONES: 'no_llego' (camion sin llegada pasada la hora pedida + margen) o 'sin_pedir' (dia siguiente sin pedido). Una vez emitido no se repite. */
class Aviso extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'trp_avisos';
    protected string $entidadEstados = 'trp_aviso';
    protected $fillable = ['tipo', 'dia', 'camion_dia_id', 'texto', 'emitido_en', 'estado_id'];

    /** Conversiones de fecha. */
    protected function casts(): array
    {
        return ['dia' => 'date', 'emitido_en' => 'datetime'];
    }
}
