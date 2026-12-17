<?php

namespace App\Modulos\Almacen\Modelos;

use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Regla de alerta de almacenaje (general si no tiene cliente): tramos de dias para carga bond y local, hora y habilitacion. */
class AlertaRegla extends Model
{
    use Auditable, SinBorrado, \App\Nucleo\Concerns\LimitadoPorCliente;

    protected $table = 'alm_alerta_reglas';
    protected string $entidadEstados = 'alm_alerta_regla';
    protected $fillable = ['cliente_id', 'dias_bond', 'dias_loc', 'habilitada', 'hora_envio', 'zona_horaria', 'modo_prueba', 'estado_id'];

    /** Conversiones de tipos. */
    protected function casts(): array
    {
        return ['habilitada' => 'boolean', 'modo_prueba' => 'boolean'];
    }

    /** Cliente de la regla (null = general). */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(\App\Modulos\Maestros\Modelos\Cliente::class, 'cliente_id');
    }

    /** Tramos como lista de numeros. */
    public static function tramos(?string $texto): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) $texto))));
    }

    /** El cliente externo solo ve lo suyo. */
    public function restringirACliente(\Illuminate\Database\Eloquent\Builder $consulta, int $clienteId): void
    {
        $consulta->where($this->getTable() . '.cliente_id', $clienteId);
    }
}
