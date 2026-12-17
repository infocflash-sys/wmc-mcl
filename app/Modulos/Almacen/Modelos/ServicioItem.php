<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Servicio pedido dentro de una orden (ingreso/egreso, transporte, screening, almacenaje...). */
class ServicioItem extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'alm_servicio_items';
    protected string $entidadEstados = 'alm_servicio_item';
    protected $fillable = ['orden_id', 'tipo', 'metodo', 'cantidad', 'ubicacion', 'notas', 'programado_en', 'iniciado_en', 'completado_en', 'retiro_desde', 'entregar_en', 'orden_entrega_numero', 'estado_id'];

    /** Conversiones de tipos. */
    protected function casts(): array
    {
        return ['iniciado_en' => 'datetime', 'completado_en' => 'datetime'];
    }

    /** Orden de servicio a la que pertenece. */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(ServicioOrden::class, 'orden_id')->withoutGlobalScopes();
    }

    /** AISLAMIENTO POR CLIENTE. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->whereIn($this->getTable() . '.orden_id', fn ($q) => $q->select('id')->from('alm_servicio_ordenes')->where('cliente_id', $clienteId));
    }
}
