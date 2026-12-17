<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\LimitadoPorCliente;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Documento adjunto a una orden de servicio (nombre y ruta; el archivo no se copia). */
class ServicioDocumento extends Model
{
    use Auditable, SinBorrado, LimitadoPorCliente;

    protected $table = 'alm_servicio_documentos';
    protected string $entidadEstados = 'alm_servicio_documento';
    protected $fillable = ['orden_id', 'nombre_archivo', 'ruta', 'subido_en', 'estado_id'];

    /** Conversiones de tipos. */
    protected function casts(): array
    {
        return ['subido_en' => 'datetime'];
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
