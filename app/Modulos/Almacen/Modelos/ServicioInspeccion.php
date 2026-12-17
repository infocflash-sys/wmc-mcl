<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Inspeccion realizada sobre la carga de una orden de servicio (resultado, piezas y CCSF). */
class ServicioInspeccion extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'alm_servicio_inspecciones';
    protected string $entidadEstados = 'alm_servicio_inspeccion';
    protected $fillable = ['orden_id', 'item_id', 'awb_numero', 'metodo', 'piezas_inspeccionadas', 'piezas_total', 'resultado', 'inspector', 'ccsf_numero', 'inspeccionada_en', 'notas', 'estado_id'];

    /** Conversiones de tipos. */
    protected function casts(): array
    {
        return ['inspeccionada_en' => 'datetime'];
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
