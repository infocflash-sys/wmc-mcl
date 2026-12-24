<?php

namespace App\Modulos\Transporte\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** LLEGADA DE CAMION A LA BODEGA: registrada por QR (con la distancia a la bodega) o a mano. Una repetida queda 'duplicada' con motivo, no se borra. */
class Llegada extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'trp_llegadas';
    protected string $entidadEstados = 'trp_llegada';
    protected $fillable = ['dia', 'hora', 'proveedor_id', 'equipo', 'chofer_nombre', 'camion_dia_id', 'lejos', 'origen', 'distancia_m', 'motivo', 'atendida_en', 'estado_id', 'origen_id'];

    /** Conversiones. */
    protected function casts(): array
    {
        return ['dia' => 'date', 'atendida_en' => 'datetime'];
    }

    /** Proveedor de transporte. */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
}
