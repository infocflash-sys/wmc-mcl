<?php

namespace App\Modulos\Aereo\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** PLAN DIARIO K9: un dia con sus franjas pedidas al proveedor. Estados: activo -> inactivo. */
class K9Dia extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'aereo_k9_dias';
    protected string $entidadEstados = 'k9_dia';

    protected $fillable = ['fecha', 'nota', 'historico', 'estado_id'];

    /** Conversiones: fecha y bandera de historico. */
    protected function casts(): array
    {
        return ['fecha' => 'date', 'historico' => 'boolean'];
    }

    /** Franjas activas del dia, ordenadas por hora. */
    public function bloques(): HasMany
    {
        return $this->hasMany(K9Bloque::class, 'dia_id')->whereHas('estado', fn ($e) => $e->where('codigo', 'activo'))->orderBy('hora_inicio');
    }
}
