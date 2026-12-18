<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Modulos\Administracion\Servicios\SegundoFactor;
use App\Nucleo\Auditoria\ServicioAuditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Segundo paso del ingreso: despues de la clave correcta, pide el codigo de la aplicacion autenticadora (o uno de respaldo).
 * Mientras no se verifica, no hay sesion abierta: solo queda el id pendiente en la sesion (10 minutos).
 */
class SegundoFactorIngresoController extends Controller
{
    /** Usuario que esta en el segundo paso, o null si no hay un ingreso pendiente vigente. */
    private function pendiente(Request $peticion): ?Usuario
    {
        $dato = $peticion->session()->get('segundo_factor_pendiente');

        return ($dato && $dato['vence'] >= now()->timestamp) ? Usuario::find($dato['id']) : null;
    }

    /** Muestra el formulario del codigo; sin ingreso pendiente vuelve al login. */
    public function mostrar(Request $peticion): View|RedirectResponse
    {
        return $this->pendiente($peticion) ? view('auth.segundo_factor') : redirect()->route('login');
    }

    /**
     * Verifica el codigo. Limite de intentos por usuario e IP; cada fallo queda auditado. Con codigo valido abre la sesion
     * (la misma rutina del ingreso normal).
     */
    public function verificar(Request $peticion, SegundoFactor $servicio, AutenticacionController $acceso): RedirectResponse
    {
        $usuario = $this->pendiente($peticion);
        if (! $usuario) {
            return redirect()->route('login')->withErrors(['email' => 'La verificación venció. Ingrese de nuevo.']);
        }
        $datos = $peticion->validate(['codigo' => ['required', 'string', 'max:20']]);
        $limite = 'sf|' . $usuario->id . '|' . $peticion->ip();

        if (RateLimiter::tooManyAttempts($limite, config('seguridad.segundo_factor_max_intentos'))) {
            ServicioAuditoria::registrar('sf_bloqueado', 'usuarios', $usuario->id);

            return back()->withErrors(['codigo' => 'Demasiados intentos. Espere un minuto.']);
        }
        if (! $servicio->verificarIngreso($usuario, $datos['codigo'])) {
            RateLimiter::hit($limite, 60);
            ServicioAuditoria::registrar('sf_fallido', 'usuarios', $usuario->id);

            return back()->withErrors(['codigo' => 'El código es incorrecto.']);
        }

        RateLimiter::clear($limite);
        $recordar = (bool) $peticion->session()->pull('segundo_factor_pendiente')['recordar'];

        return $acceso->abrirSesion($peticion, $usuario, $recordar);
    }
}
