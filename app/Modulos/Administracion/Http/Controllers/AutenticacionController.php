<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Nucleo\Auditoria\ServicioAuditoria;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Seguridad\Captcha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Inicio y cierre de sesion. Todo intento (exitoso, fallido o bloqueado) queda en auditoria.
 */
class AutenticacionController extends Controller
{
    private const MAX_INTENTOS = 5;     // intentos fallidos permitidos...
    private const VENTANA_SEG = 60;     // ...por cada minuto, por correo + IP

    public function mostrarLogin(): View
    {
        return view('auth.login', ['captcha' => $this->necesitaCaptcha(request())]);
    }

    public function ingresar(Request $peticion): RedirectResponse
    {
        $peticion->merge(['email' => mb_strtolower(trim((string) $peticion->input('email')))]);   // el correo no distingue mayusculas
        $datos = $peticion->validate([
            'email' => ['required', 'email'],
            'clave' => ['required', 'string'],
            'captcha' => ['nullable', 'string', 'max:10'],
        ]);

        $limite = mb_strtolower($datos['email']) . '|' . $peticion->ip();
        $existente = Usuario::where('email', $datos['email'])->first();

        // Demasiados intentos: se frena y se deja constancia.
        if (RateLimiter::tooManyAttempts($limite, self::MAX_INTENTOS)) {
            ServicioAuditoria::registrar('login_bloqueado', 'usuarios', $existente?->id, null, ['email' => $datos['email']]);

            return back()->withErrors(['email' => 'Demasiados intentos. Espere un minuto.'])->onlyInput('email');
        }

        // Captcha: se exige tras varios fallos desde la misma IP. Se resuelve ANTES de mirar la clave, asi un robot
        // no puede probar credenciales sin resolverlo. Un captcha mal resuelto NO suma al bloqueo de la cuenta
        // (si no, cualquiera podria bloquear cuentas ajenas); si suma al contador de la IP.
        if ($this->necesitaCaptcha($peticion) && ! Captcha::verificar($peticion->input('captcha'))) {
            RateLimiter::hit('fallos-ip|' . $peticion->ip(), 900);
            ServicioAuditoria::registrar('login_captcha_incorrecto', 'usuarios', $existente?->id, null, ['email' => $datos['email']]);

            return back()->withErrors(['captcha' => 'El código de verificación es incorrecto. Intente con el nuevo.'])->onlyInput('email');
        }

        // Solo ingresan usuarios en estado 'activo' (el filtro por estado_id va dentro de la consulta de credenciales).
        $credenciales = [
            'email' => $datos['email'],
            'password' => $datos['clave'],               // 'password' es la clave que Laravel espera; compara contra la columna `clave`
            'estado_id' => Estado::idDe('usuario', 'activo'),
        ];

        // Se validan las credenciales SIN abrir sesion todavia: si el usuario tiene segundo factor, falta el codigo.
        $usuario = Auth::validate($credenciales) ? Auth::getProvider()->retrieveByCredentials($credenciales) : null;
        if (! $usuario) {
            RateLimiter::hit($limite, self::VENTANA_SEG);
            RateLimiter::hit('fallos-ip|' . $peticion->ip(), 900);   // fallos de la IP (15 min) -> exigen captcha
            ServicioAuditoria::registrar('login_fallido', 'usuarios', $existente?->id, null, ['email' => $datos['email']]);
            $this->contarFallo($existente);

            // Mensaje unico: no revela si el correo existe o si la cuenta esta inactiva.
            return back()->withErrors(['email' => 'Credenciales incorrectas o usuario no habilitado.'])->onlyInput('email');
        }

        RateLimiter::clear($limite);
        $usuario->forceFill(['intentos_fallidos' => 0])->saveQuietly();

        // Con segundo factor activo: la sesion queda "pendiente" (solo el id, vence en 10 min) hasta verificar el codigo.
        if (app(\App\Modulos\Administracion\Servicios\SegundoFactor::class)->activo($usuario)) {
            $peticion->session()->put('segundo_factor_pendiente', ['id' => $usuario->id, 'recordar' => $peticion->boolean('recordarme'), 'vence' => now()->addMinutes(10)->timestamp]);

            return redirect()->route('login.segundo_factor');
        }

        return $this->abrirSesion($peticion, $usuario, $peticion->boolean('recordarme'));
    }

    /** Abre la sesion del usuario ya verificado (clave y, si corresponde, segundo factor): regenera la sesion, anota el acceso y audita. */
    public function abrirSesion(Request $peticion, Usuario $usuario, bool $recordar): RedirectResponse
    {
        Auth::login($usuario, $recordar);
        $peticion->session()->regenerate();             // evita fijacion de sesion
        $usuario->forceFill(['ultimo_acceso_en' => now()])->save();   // no genera auditoria (campo ignorado)
        ServicioAuditoria::registrar('login', 'usuarios', $usuario->id);

        return redirect()->intended(route('panel'));
    }

    /** true si esta IP acumulo suficientes fallos recientes como para exigir el captcha. */
    private function necesitaCaptcha(Request $peticion): bool
    {
        return RateLimiter::attempts('fallos-ip|' . $peticion->ip()) >= config('seguridad.captcha_tras_fallos');
    }

    /** Suma un fallo a la cuenta; al llegar al tope pasa a 'bloqueado'. */
    private function contarFallo(?Usuario $usuario): void
    {
        if (! $usuario || ! $usuario->estaEn('activo')) {
            return;
        }
        $usuario->forceFill(['intentos_fallidos' => $usuario->intentos_fallidos + 1])->save();
        // Tope editable en Parametros ('seguridad.max_fallos_cuenta', por defecto 10): la cuenta la desbloquea un administrador.
        $tope = (int) \App\Nucleo\Configuracion\Parametros::obtener('seguridad.max_fallos_cuenta', 10);
        if ($usuario->intentos_fallidos >= $tope) {
            $usuario->cambiarEstado('bloqueado', "Bloqueo automatico: {$tope} intentos de ingreso fallidos consecutivos");
        }
    }

    /** Cierra la sesion: queda auditado, se invalida la sesion y se regenera el token CSRF. */
    public function salir(Request $peticion): RedirectResponse
    {
        ServicioAuditoria::registrar('logout', 'usuarios', Auth::id());
        Auth::logout();
        $peticion->session()->invalidate();
        $peticion->session()->regenerateToken();

        return redirect()->route('login');
    }
}
