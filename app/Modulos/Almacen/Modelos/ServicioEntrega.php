<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Orden de entrega (DO) de la carga al transportista, con los hitos del seguimiento (sin GPS ni datos del chofer). */
class ServicioEntrega extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'alm_servicio_entregas';
    protected string $entidadEstados = 'alm_servicio_entrega';
    protected $fillable = ['numero', 'orden_id', 'cliente_id', 'empresa_transporte_id', 'awb_numero', 'piezas', 'peso_kg', 'bup_cantidad', 'transporte_tipo', 'retiro_desde', 'entregar_en', 'ulds', 'metodo_custodia', 'sello_numero', 'aceptada_en', 'en_retiro_en', 'cargada_en', 'entregada_en', 'notas_entrega', 'estado_id'];

    /** Conversiones de tipos. */
    protected function casts(): array
    {
        return ['aceptada_en' => 'datetime', 'en_retiro_en' => 'datetime', 'cargada_en' => 'datetime', 'entregada_en' => 'datetime'];
    }

    /** Orden de servicio a la que pertenece. */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(ServicioOrden::class, 'orden_id')->withoutGlobalScopes();
    }

    /** Empresa de transporte. */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(\App\Modulos\Maestros\Modelos\EmpresaTransporte::class, 'empresa_transporte_id');
    }

    /** AISLAMIENTO POR CLIENTE. */
    public function restringirACliente(Builder $consulta, int $clienteId): void
    {
        $consulta->where($this->getTable() . '.cliente_id', $clienteId);
    }
}
