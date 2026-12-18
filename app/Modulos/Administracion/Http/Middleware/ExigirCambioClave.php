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
    /**
     * Si la clave es inicial o temporal, solo deja entrar a la pantalla de cambio de clave o a cerrar
     * sesion; el resto redirige alli.
     */
    public function handle(Request $peticion, Closure $siguiente)
    {
        $usuario = $peticion->user();
        if ($usuario && $usuario->debe_cambiar_clave && ! $peticion->routeIs('cuenta.clave', 'cuenta.clave.guardar', 'logout', 'idioma.cambiar')) {
            return redirect()->route('cuenta.clave')->with('error', 'Debe cambiar su clave antes de continuar.');
        }

        return $siguiente($peticion);
    }
}
