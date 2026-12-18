<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;

/** LINEA de embalaje de un recibo de almacen (skid/caja con medidas, cbm y peso). Estados: activa -> inactiva. */
class ReciboLinea extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'alm_recibo_lineas';
    protected string $entidadEstados = 'alm_recibo_linea';

    protected $fillable = ['recibo_id', 'orden', 'embalaje', 'cantidad', 'largo_cm', 'ancho_cm', 'alto_cm', 'cbm', 'peso_kg', 'peso_original', 'peso_unidad', 'largo_original', 'ancho_original', 'alto_original', 'medida_unidad', 'mercancia_peligrosa', 'baterias_litio', 'ubicacion', 'observaciones', 'estado_id'];

    /** Conversiones: banderas verdadero/falso. */
    protected function casts(): array
    {
        return ['mercancia_peligrosa' => 'boolean', 'baterias_litio' => 'boolean'];
    }

    /** Recibo (WR) al que pertenece la linea. */
    public function recibo(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Recibo::class, 'recibo_id')->withoutGlobalScopes();
    }
}
