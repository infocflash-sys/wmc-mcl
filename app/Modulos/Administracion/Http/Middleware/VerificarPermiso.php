<?php

namespace App\Modulos\Administracion\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja pasar la peticion solo si el usuario logueado tiene el permiso indicado.
 * Uso en rutas: ->middleware('permiso:administracion.usuarios.ver')
 */
class VerificarPermiso
{
    public function handle(Request $peticion, Closure $siguiente, string $permiso): Response
    {
        $usuario = $peticion->user();

        // Sin sesion o sin el permiso => 403 (la ruta de login ya cubre a los anonimos).
        abort_unless($usuario && $usuario->tienePermiso($permiso), 403, 'No tiene permiso para esta accion.');

        return $siguiente($peticion);
    }
}
