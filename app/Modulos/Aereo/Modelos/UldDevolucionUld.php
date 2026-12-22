<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** ULD incluida en una devolucion (numero y, si existe, la ULD armada). Estado: vigente. */
class UldDevolucionUld extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_uld_devolucion_ulds';
    protected string $entidadEstados = 'uld_devolucion_uld';

    protected $fillable = ['devolucion_id', 'uld_numero', 'uld_id', 'estado_id'];

    /** Veces que esta ULD se cargo a mano (con la aerolinea duena, el cliente y el AWB). */
    public function entradasManuales(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UldEntradaManual::class, 'devolucion_uld_id');
    }
}
