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
    /**
     * Deja pasar solo si el usuario tiene el permiso; si no, anota el permiso que faltaba (lo lee el
     * registro de accesos denegados) y responde 403.
     */
    public function handle(Request $peticion, Closure $siguiente, string $permiso): Response
    {
        $usuario = $peticion->user();

        // Sin sesion o sin el permiso => 403 (la ruta de login ya cubre a los anonimos).
        if (! ($usuario && $usuario->tienePermiso($permiso))) {
            $peticion->attributes->set('permiso_requerido', $permiso);   // lo lee el registro de accesos denegados (bootstrap/app.php)
            abort(403, 'No tiene permiso para esta accion.');
        }

        return $siguiente($peticion);
    }
}
