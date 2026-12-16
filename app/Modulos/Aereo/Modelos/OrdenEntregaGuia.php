<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** GUIA (AWB) incluida en una orden de entrega, con sus piezas y kilos al momento de entregar. Estados: activa -> inactiva. */
class OrdenEntregaGuia extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_orden_entrega_guias';
    protected string $entidadEstados = 'orden_entrega_guia';

    protected $fillable = ['orden_entrega_id', 'guia_id', 'awb', 'piezas', 'peso_kg', 'destino', 'aerolinea', 'vuelo_numero', 'estado_id'];

    /** Guia del sistema (si el AWB se concilio con una). */
    public function guia(): BelongsTo
    {
        return $this->belongsTo(Guia::class, 'guia_id')->withoutGlobalScopes();
    }
}
