<?php

namespace App\Modulos\Avianca\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** LINEA de una etiqueta de pallet: cuantas piezas y kilos de una guia viajan en ese pallet. Estados: vigente, corregida. */
class PalletTagLinea extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'avi_pallet_tag_lineas';
    protected string $entidadEstados = 'avi_pallet_linea';
    protected $fillable = ['pallet_tag_id', 'awb_numero', 'piezas', 'peso_kg', 'observacion', 'estado_id', 'origen_id'];


    /** Etiqueta a la que pertenece la linea. */
    public function palletTag(): BelongsTo
    {
        return $this->belongsTo(PalletTag::class, 'pallet_tag_id');
    }
}
