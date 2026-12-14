<?php

namespace App\Modulos\Administracion\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Si la clave del usuario es inicial o temporal (`debe_cambiar_clave`), solo puede ir a la
 * pantalla de cambio de clave o salir. Todo lo demas lo redirige alli.
 */
class ExigirCambioClave
{
    public function handle(Request $peticion, Closure $siguiente)
    {
        $usuario = $peticion->user();
        if ($usuario && $usuario->debe_cambiar_clave && ! $peticion->routeIs('cuenta.clave', 'cuenta.clave.guardar', 'logout')) {
            return redirect()->route('cuenta.clave')->with('error', 'Debe cambiar su clave antes de continuar.');
        }

        return $siguiente($peticion);
    }
}
