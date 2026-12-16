<?php

namespace App\Modulos\Aereo\Modelos;

use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * TARIFA DE UN CLIENTE: precio de un concepto (opcionalmente solo para una aerolinea) con vigencia por fechas. Estados: vigente ->
 * reemplazada. Una tarifa reemplazada nunca se toca: es el historial. Se cambia SOLO con ServicioTarifario (cierra la anterior y
 * abre la nueva). `es_vigente` es 1 mientras vige y NULL despues: la base impide dos vigentes para el mismo cliente + concepto + aerolinea.
 */
class TarifaCliente extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'tarifas_cliente';
    protected string $entidadEstados = 'tarifa_cliente';

    protected $fillable = ['cliente_id', 'concepto_id', 'aerolinea_id', 'aerolinea_texto', 'tarifa', 'cargo_minimo', 'moneda', 'habilitada', 'vigente_desde', 'vigente_hasta', 'es_vigente', 'estado_id'];

    /** Conversiones: bandera y fechas de vigencia. */
    protected function casts(): array
    {
        return ['habilitada' => 'boolean', 'vigente_desde' => 'date', 'vigente_hasta' => 'date'];
    }

    /** Cliente dueño de la tarifa. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    /** Concepto que se cobra. */
    public function concepto(): BelongsTo
    {
        return $this->belongsTo(TarifaConcepto::class, 'concepto_id');
    }

    /** Aerolinea a la que aplica (null = todas). */
    public function aerolinea(): BelongsTo
    {
        return $this->belongsTo(Aerolinea::class, 'aerolinea_id');
    }

    /** Cierra esta version el dia anterior a `$desde` y la pasa a reemplazada (queda como historial). */
    public function reemplazar(\Carbon\CarbonInterface $desde): void
    {
        $this->vigente_hasta = $desde->copy()->subDay();
        $this->es_vigente = null;
        $this->cambiarEstado('reemplazada', 'Reemplazada por una tarifa nueva');
    }
}
