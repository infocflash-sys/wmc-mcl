<?php

namespace App\Modulos\Transporte\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** CAMION PEDIDO PARA UN DIA: hora (de Miami), equipo y proveedor. Si ya no se necesita pasa a 'cancelado' con motivo; no se borra. */
class CamionDia extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'trp_camiones_dia';
    protected string $entidadEstados = 'trp_camion_dia';
    protected $fillable = ['dia', 'hora', 'equipo', 'proveedor_id', 'nota', 'estado_id'];

    /** Conversion: el dia es una fecha sin hora. */
    protected function casts(): array
    {
        return ['dia' => 'date'];
    }

    /** Proveedor al que se le pidio. */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
}
