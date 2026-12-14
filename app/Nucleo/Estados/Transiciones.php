<?php

namespace App\Nucleo\Estados;

use App\Nucleo\Excepciones\TransicionNoPermitida;
use Illuminate\Support\Facades\DB;

/**
 * Consulta la maquina de estados declarada en `estado_transiciones`.
 * (La misma regla la hace cumplir tambien un trigger de la base de datos.)
 */
class Transiciones
{
    /**
     * Verifica que un elemento de tipo `$entidad` pueda pasar de `$origenId` a `$destinoId`.
     * Si la entidad no tiene transiciones declaradas, el estado es libre y no se valida nada.
     *
     * @throws TransicionNoPermitida si el paso no existe o falta el motivo exigido
     */
    public static function validar(string $entidad, int $origenId, int $destinoId, ?string $motivo): void
    {
        $declaradas = DB::table('estado_transiciones')->where('entidad', $entidad);

        if (! (clone $declaradas)->exists()) {
            return; // entidad de estado libre
        }

        $regla = (clone $declaradas)
            ->where('estado_origen_id', $origenId)
            ->where('estado_destino_id', $destinoId)
            ->where('activa', true)
            ->first();

        if (! $regla) {
            $nombres = Estado::whereIn('id', [$origenId, $destinoId])->pluck('codigo', 'id');
            throw new TransicionNoPermitida(
                "Transicion no permitida para {$entidad}: " . ($nombres[$origenId] ?? $origenId) . ' -> ' . ($nombres[$destinoId] ?? $destinoId)
            );
        }

        if ($regla->requiere_motivo && trim((string) $motivo) === '') {
            throw new TransicionNoPermitida("Este cambio de estado de {$entidad} exige indicar el motivo.");
        }
    }
}
