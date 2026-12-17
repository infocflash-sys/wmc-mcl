<?php

namespace App\Modulos\Transporte\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** COLA DE CHOFERES: el chofer se anuncia al llegar a la bodega y la fila vence sola a las 3 horas. Esperando, vinculada a una orden de entrega o vencida. */
class ColaChofer extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'trp_cola_choferes';
    protected string $entidadEstados = 'trp_cola';
    protected $fillable = ['proveedor_id', 'chofer_nombre', 'anunciado_en', 'vence_en', 'orden_entrega_id', 'estado_id', 'origen_id'];

    /** Fechas. */
    protected function casts(): array
    {
        return ['anunciado_en' => 'datetime', 'vence_en' => 'datetime'];
    }

    /** Proveedor de transporte. */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
}
