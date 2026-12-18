<?php

namespace App\Modulos\Administracion\Http\Middleware;

use App\Modulos\Administracion\Servicios\SegundoFactor;
use Closure;
use Illuminate\Http\Request;

/**
 * Los roles que exigen segundo factor (administrador, gerente) sin el factor activado solo pueden ir a su pantalla de
 * alta, cambiar la clave, cambiar idioma o salir: el resto los redirige a activarlo.
 */
class ExigirSegundoFactor
{
    /** Redirige al alta del segundo factor si el rol lo exige y todavia no lo activó. */
    public function handle(Request $peticion, Closure $siguiente)
    {
        $usuario = $peticion->user();
        if ($usuario && ! $peticion->routeIs('cuenta.segundo_factor*', 'cuenta.clave', 'cuenta.clave.guardar', 'logout', 'idioma.cambiar')) {
            $servicio = app(SegundoFactor::class);
            if ($servicio->requerido($usuario) && ! $servicio->activo($usuario)) {
                return redirect()->route('cuenta.segundo_factor')->with('error', 'Su rol exige activar el segundo factor de autenticación para continuar.');
            }
        }

        return $siguiente($peticion);
    }
}
