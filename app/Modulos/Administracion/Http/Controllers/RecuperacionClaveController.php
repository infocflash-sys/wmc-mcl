<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Nucleo\Auditoria\ServicioAuditoria;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Seguridad\ReglaClaveSegura;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * "Olvide mi clave": envia por correo un enlace de un solo uso (vence en 60 minutos).
 * Nunca revela si el correo existe. En la base solo queda el hash del token.
 */
class RecuperacionClaveController extends Controller
{
    private const MAX_SOLICITUDES_HORA = 3;

    public function formularioSolicitud(): View
    {
        return view('auth.olvide');
    }

    public function enviar(Request $peticion): RedirectResponse
    {
        $datos = $peticion->validate(['email' => ['required', 'email']]);
        $email = mb_strtolower(trim($datos['email']));
        $limite = 'recuperar|' . $email . '|' . $peticion->ip();
        $respuesta = back()->with('ok', 'Si el correo corresponde a un usuario activo, recibirá un enlace para restablecer la clave.');

        if (RateLimiter::tooManyAttempts($limite, self::MAX_SOLICITUDES_HORA)) {
            return $respuesta;      // misma respuesta: no se informa nada al que insiste
        }
        RateLimiter::hit($limite, 3600);

        $usuario = Usuario::where('email', $email)->where('estado_id', Estado::idDe('usuario', 'activo'))->first();
        if ($usuario) {
            $token = Str::random(64);
            $vigenciaMin = (int) \App\Nucleo\Configuracion\Parametros::obtener('seguridad.vigencia_recuperacion_min', 60);   // editable en Parametros
            DB::transaction(function () use ($usuario, $token, $peticion, $vigenciaMin) {
                // Las solicitudes anteriores sin usar quedan invalidadas (se marcan, no se borran).
                DB::table('recuperaciones_clave')->where('usuario_id', $usuario->id)->whereNull('usada_en')->update(['usada_en' => now()]);
                DB::table('recuperaciones_clave')->insert([
                    'usuario_id' => $usuario->id, 'token_hash' => hash('sha256', $token),
                    'expira_en' => now()->addMinutes($vigenciaMin), 'ip_solicitud' => $peticion->ip(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            });
            $enlace = route('clave.restablecer', ['token' => $token]);
            Mail::raw("Para restablecer su clave de WMS MCL ingrese a:\n{$enlace}\n\nEl enlace vence en {$vigenciaMin} minutos y sirve una sola vez. Si no lo pidió, ignore este mensaje.",
                fn ($m) => $m->to($usuario->email)->subject('Restablecer clave - WMS MCL'));
            ServicioAuditoria::registrar('recuperacion_clave_solicitada', 'usuarios', $usuario->id, null, ['ip' => $peticion->ip()]);
        }

        return $respuesta;
    }

    public function formularioRestablecer(string $token): View|RedirectResponse
    {
        if (! $this->solicitudVigente($token)) {
            return redirect()->route('clave.olvide')->withErrors(['email' => 'El enlace no es válido o venció. Pida uno nuevo.']);
        }

        return view('auth.restablecer', ['token' => $token]);
    }

    public function restablecer(Request $peticion, string $token): RedirectResponse
    {
        $solicitud = $this->solicitudVigente($token);
        if (! $solicitud) {
            return redirect()->route('clave.olvide')->withErrors(['email' => 'El enlace no es válido o venció. Pida uno nuevo.']);
        }
        $datos = $peticion->validate(['clave_nueva' => ['required', 'string', 'min:10', 'confirmed', new ReglaClaveSegura(Usuario::find($solicitud->usuario_id)?->email)]]);

        DB::transaction(function () use ($solicitud, $datos) {
            $usuario = Usuario::findOrFail($solicitud->usuario_id);
            $usuario->fill(['clave' => $datos['clave_nueva']])
                ->forceFill(['debe_cambiar_clave' => false, 'clave_cambiada_en' => now(), 'intentos_fallidos' => 0])->save();
            DB::table('recuperaciones_clave')->where('id', $solicitud->id)->update(['usada_en' => now()]);
            ServicioAuditoria::registrar('clave_restablecida', 'usuarios', $usuario->id);
        });

        return redirect()->route('login')->with('ok', 'Clave restablecida. Ya puede ingresar.');
    }

    /** Solicitud sin usar, no vencida y de un usuario todavia activo. */
    private function solicitudVigente(string $token): ?object
    {
        return DB::table('recuperaciones_clave as r')
            ->join('usuarios as u', 'u.id', '=', 'r.usuario_id')
            ->where('r.token_hash', hash('sha256', $token))
            ->whereNull('r.usada_en')->where('r.expira_en', '>', now())
            ->where('u.estado_id', Estado::idDe('usuario', 'activo'))
            ->select('r.*')->first();
    }
}
