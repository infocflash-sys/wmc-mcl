<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * LECTURA de una bolsa dentro de un split. Resultados: `ok` (bolsa del manifiesto, primera vez), `duplicado` (ya leida),
 * `no_encontrado` (no pertenece al manifiesto) y `retirado` (evento de retiro manual). Una lectura `ok` que luego se retira
 * queda "anulada" con su motivo: el historial completo se conserva.
 */
class SplitEscaneo extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_split_escaneos';
    protected string $entidadEstados = 'escaneo';

    protected $fillable = ['split_id', 'codigo', 'resultado', 'fuente', 'leido_en', 'agente', 'motivo', 'estado_id'];

    /** Conversion: la hora de lectura es fecha-hora. */
    protected function casts(): array
    {
        return ['leido_en' => 'datetime'];
    }

    /** Split al que pertenece. */
    public function split(): BelongsTo
    {
        return $this->belongsTo(Split::class, 'split_id');
    }
}
