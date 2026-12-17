<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** TARIFA DE FLETE PROPIA DE UN CLIENTE (reemplaza la general de la ruta). Estados: activa -> inactiva. */
class FleteTarifaCliente extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_flete_tarifas_cliente';
    protected string $entidadEstados = 'flete_tarifa_cliente';

    protected $fillable = ['flete_tarifa_id', 'cliente_id', 'tarifa_kg', 'combustible_kg', 'all_in_kg', 'premium_kg', 'minimo_awb', 'estado_id'];

    /** Tarifa general de la ruta que reemplaza. */
    public function tarifa(): BelongsTo
    {
        return $this->belongsTo(FleteTarifa::class, 'flete_tarifa_id');
    }
}
