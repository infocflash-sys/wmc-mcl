<?php

namespace App\Modulos\Aereo\Modelos;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Modulos\Maestros\Modelos\EmpresaTransporte;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * ORDEN DE ENTREGA (DO): acompana la carga de la bodega a la aerolinea. Estados: borrador -> despachada.
 * Se despacha solo con al menos una guia, y desde ese momento no se le agregan ni quitan guias (se corrige desde Mantenimiento).
 */
class OrdenEntrega extends Model
{
    use Auditable, SinBorrado;

    public const CUSTODIAS = ['sello' => 'Sello', 'escolta' => 'Escolta', 'vehiculo_cerrado' => 'Vehículo cerrado'];

    protected $table = 'aereo_ordenes_entrega';
    protected string $entidadEstados = 'orden_entrega';

    protected $fillable = ['numero', 'metodo_custodia', 'sello_numero', 'escolta_nombre', 'empresa_transporte_id', 'agente_mcl', 'aceptado_para', 'tipo_screening_ccsf', 'origen', 'fecha', 'estado_id'];

    /** Conversion: fecha de la orden. */
    protected function casts(): array
    {
        return ['fecha' => 'datetime'];
    }

    /** Numero correlativo DO-xxxxxxx al crear (si no se indico uno, p. ej. al conciliar). */
    protected static function booted(): void
    {
        static::creating(function (self $o) {
            $o->numero ??= Numeracion::tomar('orden_entrega');
        });
    }

    /** Empresa de transporte que lleva la carga. */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(EmpresaTransporte::class, 'empresa_transporte_id');
    }

    /** Guias de la orden (solo las activas). */
    public function guias(): HasMany
    {
        return $this->hasMany(OrdenEntregaGuia::class, 'orden_entrega_id')->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'));
    }

    /** ULD cargadas (solo las activas). */
    public function ulds(): HasMany
    {
        return $this->hasMany(OrdenEntregaUld::class, 'orden_entrega_id')->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'));
    }

    /** Seguimiento del camion (por hitos). */
    public function seguimiento(): HasOne
    {
        return $this->hasOne(EntregaSeguimiento::class, 'orden_entrega_id');
    }

    /** Despacha la orden: exige al menos una guia y crea el seguimiento del camion en estado pendiente. */
    public function despachar(): void
    {
        if ($this->guias()->count() === 0) {
            throw new OperacionNoPermitida('La orden no tiene guías: agregue al menos una antes de despachar.');
        }
        $this->cambiarEstado('despachada', 'Orden despachada');
        EntregaSeguimiento::firstOrCreate(['orden_entrega_id' => $this->id], ['estado_id' => \App\Nucleo\Estados\Estado::idDe('entrega_seguimiento', 'pendiente')]);
    }
}
