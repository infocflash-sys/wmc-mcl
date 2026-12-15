<?php

namespace App\Nucleo\Seguridad;

use App\Nucleo\Auditoria\ServicioAuditoria;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Defensa anti-automatizacion para los formularios SIN sesion (login, recuperar clave). Capas:
 *  1. Clientes de script/automatizacion (curl, python, headless, selenium...) o sin User-Agent: 403.
 *  2. Honeypot: el campo oculto `sitio_web` solo lo completa un robot que rellena todo.
 *  3. Token de tiempo `_t` (cifrado): un envio mas rapido que el minimo humano, vencido o adulterado se rechaza.
 * Cada rechazo se audita ('bot_detectado') y suma al limite de la IP. Los mensajes al usuario son genericos.
 */
class ProtegerFormularioPublico
{
    private const CLIENTES_AUTOMATICOS = '/(curl|wget|python|requests|httpclient|okhttp|go-http|libwww|java\/|axios|node-fetch|undici|postman|insomnia|scrapy|headless|selenium|puppeteer|playwright|phantomjs|httpie|bot\b|spider|crawler)/i';

    /**
     * En cada POST publico aplica, en orden: bloqueo de clientes automatizados, trampa invisible
     * (honeypot) y token de tiempo.
     */
    public function handle(Request $peticion, Closure $siguiente)
    {
        if (! $peticion->isMethod('POST')) {
            return $siguiente($peticion);
        }

        $agente = (string) $peticion->userAgent();
        if (config('seguridad.bloquear_automatizacion') && ($agente === '' || preg_match(self::CLIENTES_AUTOMATICOS, $agente))) {
            $this->rechazar($peticion, 'cliente_automatico');
            abort(403, 'Acceso no permitido.');
        }

        if (filled($peticion->input('sitio_web'))) {
            return $this->rechazar($peticion, 'honeypot');
        }

        if (config('seguridad.exigir_token_formulario') && ! $this->tokenValido((string) $peticion->input('_t'))) {
            return $this->rechazar($peticion, 'token_tiempo');
        }

        return $siguiente($peticion);
    }

    /** Descifra el token y comprueba que el formulario no se envio ni demasiado rapido ni vencido. */
    private function tokenValido(string $token): bool
    {
        try {
            $emitido = (int) Crypt::decryptString($token);
        } catch (\Throwable) {
            return false;
        }
        $edad = time() - $emitido;

        return $edad >= config('seguridad.tiempo_minimo_formulario') && $edad <= config('seguridad.tiempo_maximo_formulario');
    }

    /** Cuenta el intento para exigir captcha, lo audita como bot_detectado y devuelve un error generico. */
    private function rechazar(Request $peticion, string $motivo)
    {
        RateLimiter::hit('fallos-ip|' . $peticion->ip(), 900);   // cuenta para exigir captcha
        ServicioAuditoria::registrar('bot_detectado', 'seguridad', null, null, ['motivo' => $motivo, 'ruta' => $peticion->path(), 'agente' => mb_substr((string) $peticion->userAgent(), 0, 120)]);

        return back()->withErrors(['email' => 'No se pudo procesar la solicitud. Recargue la página e intente de nuevo.'])->onlyInput('email');
    }
}
