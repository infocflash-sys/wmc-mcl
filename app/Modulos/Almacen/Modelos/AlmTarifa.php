<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** CONCEPTO DEL TARIFARIO DE ALMACEN (precio de lista). Estados: activa, inactiva. El evento dice cuando se cobra: recepcion, despacho, opcional o manual. */
class AlmTarifa extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_tarifas';
    protected string $entidadEstados = 'alm_tarifa';
    protected $fillable = ['nombre', 'evento', 'unidad', 'precio', 'moneda', 'cargo_tipo', 'contenedor_tamano', 'loading_tipo', 'observaciones', 'orden', 'estado_id', 'origen_id'];

    /** Conversion del precio (4 decimales). */
    protected function casts(): array
    {
        return ['precio' => 'decimal:4'];
    }
}
