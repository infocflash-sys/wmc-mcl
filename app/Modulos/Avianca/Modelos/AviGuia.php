<?php

namespace App\Modulos\Avianca\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** GUIA (AWB) dentro de un vuelo de handling. Estados: activa, retirada (se quito del vuelo o se movio a otro, con motivo). */
class AviGuia extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'avi_guias';
    protected string $entidadEstados = 'avi_guia';
    protected $fillable = ['vuelo_id', 'awb_numero', 'piezas', 'peso_bruto_kg', 'peso_cobrable_kg', 'agente', 'consignatario', 'embarcador', 'mercancia_peligrosa', 'baterias_litio', 'facturable', 'kg_facturable_manual', 'movida_desde_vuelo_id', 'motivo_retiro', 'estado_id', 'origen_id'];

    /** Conversiones: banderas. */
    protected function casts(): array
    {
        return ['mercancia_peligrosa' => 'boolean', 'baterias_litio' => 'boolean', 'facturable' => 'boolean'];
    }

    /** Vuelo de la guia. */
    public function vuelo(): BelongsTo
    {
        return $this->belongsTo(AviVuelo::class, 'vuelo_id');
    }
}
