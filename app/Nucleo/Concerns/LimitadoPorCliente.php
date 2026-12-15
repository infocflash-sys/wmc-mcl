<?php

namespace App\Nucleo\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * AISLAMIENTO POR CLIENTE. Un modelo que usa este rasgo queda filtrado AUTOMATICAMENTE (filtro global) cuando quien
 * esta conectado es un usuario externo (tiene `cliente_id`): solo ve y toca lo de su cliente. Personal interno, consola
 * y seeders (sin usuario conectado) no se filtran.
 *
 * Como es un filtro global de Eloquent, alcanza TODO: listados, fichas por id (un id ajeno da 404 como si no existiera,
 * sin revelar que existe), relaciones, conteos y validaciones `exists`. El modelo debe implementar
 * `restringirACliente(Builder $consulta, int $clienteId)` indicando como llega hasta el cliente. Dentro de esa funcion se
 * usa `withoutGlobalScopes()` en las subconsultas para que la regla sea explicita y no dependa de otros filtros.
 */
trait LimitadoPorCliente
{
    /**
     * Registra el filtro global: si quien esta conectado es un usuario externo, toda consulta del
     * modelo queda limitada a su cliente.
     */
    public static function bootLimitadoPorCliente(): void
    {
        static::addGlobalScope('alcance_cliente', new class implements Scope {
            public function apply(Builder $consulta, Model $modelo): void
            {
                $usuario = Auth::user();
                if ($usuario && $usuario->cliente_id) {
                    $modelo->restringirACliente($consulta, (int) $usuario->cliente_id);
                }
            }
        });
    }

    /** Como se llega desde este modelo hasta su cliente. */
    abstract public function restringirACliente(Builder $consulta, int $clienteId): void;
}
