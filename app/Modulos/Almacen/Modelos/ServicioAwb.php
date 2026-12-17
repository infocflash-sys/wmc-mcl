<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Guia de una orden de servicio: linea de carga o AWB de un ULD a desarmar. */
class ServicioAwb extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'alm_servicio_awbs';
    protected string $entidadEstados = 'alm_servicio_awb';
    protected $fillable = ['orden_id', 'clase', 'awb_numero', 'referencia', 'piezas', 'peso_kg', 'piezas_recibidas', 'peso_recibido_kg', 'confirmada', 'nota', 'estado_id'];

    /** Conversiones de tipos. */
    protected function casts(): array
    {
        return ['confirmada' => 'boolean'];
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
