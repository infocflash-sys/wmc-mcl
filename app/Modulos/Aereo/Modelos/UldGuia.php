<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** GUIA CARGADA en una ULD (con sus piezas y kilos). Estados: activa -> inactiva (se quito; no se borra). */
class UldGuia extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_uld_guias';
    protected string $entidadEstados = 'uld_guia';

    protected $fillable = ['uld_id', 'guia_id', 'piezas', 'peso_kg', 'es_activa', 'estado_id'];

    /** Conversion: kilos con 3 decimales. */
    protected function casts(): array
    {
        return ['peso_kg' => 'decimal:3'];
    }

    /** ULD en la que esta. */
    public function uld(): BelongsTo
    {
        return $this->belongsTo(Uld::class, 'uld_id');
    }

    /** Guia cargada. */
    public function guia(): BelongsTo
    {
        return $this->belongsTo(Guia::class, 'guia_id')->withoutGlobalScopes();
    }
}
