<?php

namespace App\Modulos\Avianca\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** VUELO de handling a la aerolinea. Estados: abierto (se cargan guias y pallets) -> despachado; cancelado (con motivo). Solo los despachados se liquidan. */
class AviVuelo extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'avi_vuelos';
    protected string $entidadEstados = 'avi_vuelo';
    protected $fillable = ['numero_vuelo', 'salida_en', 'origen', 'destino', 'mercancia_peligrosa', 'baterias_litio', 'aereo_vuelo_id', 'motivo_cancelacion', 'estado_id', 'origen_id'];

    /** Conversiones: fecha de salida y banderas. */
    protected function casts(): array
    {
        return ['salida_en' => 'datetime', 'mercancia_peligrosa' => 'boolean', 'baterias_litio' => 'boolean'];
    }

    /** Guias del vuelo (sin las retiradas). */
    public function guias(): HasMany
    {
        return $this->hasMany(AviGuia::class, 'vuelo_id')->orderBy('awb_numero');
    }

    /** Etiquetas de pallet del vuelo. */
    public function palletTags(): HasMany
    {
        return $this->hasMany(PalletTag::class, 'vuelo_id')->orderBy('id');
    }
}
