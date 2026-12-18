<?php

namespace App\Modulos\Avianca\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ETIQUETA DE PALLET: lista de guias con su peso en un pallet del vuelo. Estados: activo, duplicado (mala lectura repetida: no suma peso). */
class PalletTag extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'avi_pallet_tags';
    protected string $entidadEstados = 'avi_pallet_tag';
    protected $fillable = ['vuelo_id', 'pallet_numero', 'destino', 'fecha', 'piezas_total', 'peso_total_kg', 'duplicado_de_id', 'nota', 'estado_id', 'origen_id'];

    /** Conversiones: fecha. */
    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    /** Lineas (guia, piezas, peso) de la etiqueta. */
    public function lineas(): HasMany
    {
        return $this->hasMany(PalletTagLinea::class, 'pallet_tag_id')->orderBy('id');
    }

    /** Vuelo de handling al que pertenece la etiqueta. */
    public function vuelo(): BelongsTo
    {
        return $this->belongsTo(AviVuelo::class, 'vuelo_id');
    }
}
