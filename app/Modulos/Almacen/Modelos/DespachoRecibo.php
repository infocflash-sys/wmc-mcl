<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** RECIBO incluido en un despacho en contenedor. Estados: activo -> inactivo (se saco del despacho). */
class DespachoRecibo extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_despacho_recibos';
    protected string $entidadEstados = 'alm_despacho_recibo';

    protected $fillable = ['despacho_id', 'recibo_id', 'estado_id'];

    /** Recibo (sin el filtro por cliente: lo usa personal interno). */
    public function recibo(): BelongsTo
    {
        return $this->belongsTo(Recibo::class, 'recibo_id')->withoutGlobalScopes();
    }
}
