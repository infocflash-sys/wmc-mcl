<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ULD ARMADA para un vuelo (build up). Estados: abierta (se le cargan o quitan guias) <-> cerrada (lista para el avion).
 * Reglas: solo guias del MISMO vuelo y no canceladas; la misma guia no va dos veces activa; el peso bruto (guias + tara)
 * no supera el maximo del tipo; una ULD cerrada no se modifica (se reabre con motivo).
 */
class Uld extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_ulds';
    protected string $entidadEstados = 'uld';

    protected $fillable = ['vuelo_id', 'uld_tipo_id', 'numero', 'destino', 'peso_bruto_manual_kg', 'notas', 'estado_id'];

    /** Vuelo para el que se arma. */
    public function vuelo(): BelongsTo
    {
        return $this->belongsTo(Vuelo::class, 'vuelo_id');
    }

    /** Tipo de ULD (tara y maximo). */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(UldTipo::class, 'uld_tipo_id');
    }

    /** Guias cargadas actualmente. */
    public function cargas(): HasMany
    {
        return $this->hasMany(UldGuia::class, 'uld_id')->where('es_activa', 1);
    }

    /** Kilos de las guias cargadas mas la tara (peso bruto calculado). */
    public function pesoBrutoKg(): float
    {
        return (float) $this->cargas()->sum('peso_kg') + $this->tipo->tara_kg;
    }

    /** Carga una guia (piezas y kilos por defecto: los de la guia). Valida vuelo, estado, duplicado y peso maximo. */
    public function cargar(Guia $guia, ?int $piezas = null, ?float $peso = null): UldGuia
    {
        if (! $this->estaEn('abierta')) {
            throw new OperacionNoPermitida('La ULD está cerrada: reábrala para cargar guías.');
        }
        if ((int) $guia->booking->vuelo_id !== (int) $this->vuelo_id) {
            throw new OperacionNoPermitida('La guía pertenece a otro vuelo.');
        }
        if ($guia->estaEn('cancelada')) {
            throw new OperacionNoPermitida('La guía está cancelada.');
        }
        if (UldGuia::where(['uld_id' => $this->id, 'guia_id' => $guia->id, 'es_activa' => 1])->exists()) {
            throw new OperacionNoPermitida('La guía ya está cargada en esta ULD.');
        }
        $peso ??= (float) ($guia->peso_bruto_kg ?? 0);
        if ($this->pesoBrutoKg() + $peso > $this->tipo->peso_maximo_kg) {
            throw new OperacionNoPermitida("Se supera el peso máximo de la ULD ({$this->tipo->peso_maximo_kg} kg con tara).");
        }

        return UldGuia::create(['uld_id' => $this->id, 'guia_id' => $guia->id, 'piezas' => $piezas ?? $guia->piezas_declaradas, 'peso_kg' => $peso, 'es_activa' => 1, 'estado_id' => Estado::idDe('uld_guia', 'activa')]);
    }

    /** Quita una guia de la ULD (queda inactiva, con motivo). */
    public function quitar(UldGuia $carga, string $motivo): void
    {
        if (! $this->estaEn('abierta')) {
            throw new OperacionNoPermitida('La ULD está cerrada: reábrala para quitar guías.');
        }
        $carga->es_activa = null;
        $carga->cambiarEstado('inactiva', $motivo);
    }
}
