<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** ULD cargada a mano para devolver (con aerolinea duena, cliente y AWB opcionales). Estados: vigente -> anulada (con motivo). */
class UldEntradaManual extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_uld_entradas_manuales';
    protected string $entidadEstados = 'uld_entrada_manual';

    protected $fillable = ['uld_numero', 'aerolinea', 'cliente_nombre', 'awb', 'cargada_en', 'devolucion_uld_id', 'estado_id'];

    /** Conversion: fecha-hora de la carga manual. */
    protected function casts(): array
    {
        return ['cargada_en' => 'datetime'];
    }

    /** ULD de la devolucion a la que corresponde, si ya se devolvio. */
    public function devolucionUld(): BelongsTo
    {
        return $this->belongsTo(UldDevolucionUld::class, 'devolucion_uld_id');
    }
}
