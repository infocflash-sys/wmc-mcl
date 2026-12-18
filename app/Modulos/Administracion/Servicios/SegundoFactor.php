<?php

namespace App\Modulos\Administracion\Servicios;

use App\Modulos\Administracion\Modelos\CodigoRespaldo;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Nucleo\Auditoria\ServicioAuditoria;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Seguridad\Totp;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;

/**
 * Reglas del segundo factor (TOTP): quien lo debe tener, alta con confirmacion, verificacion en el ingreso
 * (codigo de la aplicacion o codigo de respaldo), reinicio. Cada hecho queda en la auditoria; nunca se registran secretos.
 */
class SegundoFactor
{
    private const CANTIDAD_RESPALDO = 8;

    /** ¿El usuario tiene el segundo factor activado y confirmado? */
    public function activo(Usuario $usuario): bool
    {
        return $usuario->totp_confirmado_en !== null && $usuario->totp_secreto !== null;
    }

    /** ¿Debe tenerlo por su rol? (administradores y gerentes, configurable en config/seguridad.php). */
    public function requerido(Usuario $usuario): bool
    {
        if (! config('seguridad.segundo_factor_obligatorio')) {
            return false;
        }
        $activo = Estado::idDe('asignacion', 'activo');

        return $usuario->roles()->wherePivot('estado_id', $activo)->whereIn('roles.codigo', config('seguridad.segundo_factor_roles'))->exists();
    }

    /** Prepara el alta: genera (o reutiliza, si aun no se confirmo) el secreto y lo guarda cifrado. Devuelve el secreto. */
    public function prepararAlta(Usuario $usuario): string
    {
        if ($usuario->totp_secreto === null || $usuario->totp_confirmado_en !== null) {
            $usuario->forceFill(['totp_secreto' => Totp::generarSecreto(), 'totp_confirmado_en' => null, 'totp_ultimo_paso' => null])->save();
        }

        return $usuario->totp_secreto;
    }

    /** Imagen QR (SVG) de la direccion otpauth del usuario. */
    public function qrSvg(Usuario $usuario): string
    {
        $escritor = new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd()));

        return $escritor->writeString(Totp::uri($usuario->totp_secreto, $usuario->email));
    }

    /**
     * Confirma el alta con el primer codigo que muestra la aplicacion. Devuelve los codigos de respaldo en claro
     * (se muestran UNA vez) o null si el codigo no coincide.
     */
    public function confirmar(Usuario $usuario, string $codigo): ?array
    {
        $paso = $usuario->totp_secreto ? Totp::verificar($usuario->totp_secreto, $codigo) : null;
        if ($paso === null) {
            ServicioAuditoria::registrar('sf_confirmacion_fallida', 'usuarios', $usuario->id);

            return null;
        }
        $usuario->forceFill(['totp_confirmado_en' => now(), 'totp_ultimo_paso' => $paso])->save();
        ServicioAuditoria::registrar('sf_activado', 'usuarios', $usuario->id);

        return $this->generarRespaldo($usuario);
    }

    /** Anula los codigos de respaldo vigentes y crea un juego nuevo; devuelve los codigos en claro. */
    public function generarRespaldo(Usuario $usuario): array
    {
        $this->anularRespaldo($usuario);
        $claros = [];
        for ($i = 0; $i < self::CANTIDAD_RESPALDO; $i++) {
            $claro = strtolower(bin2hex(random_bytes(2)) . '-' . bin2hex(random_bytes(2)));
            $claros[] = $claro;
            CodigoRespaldo::create(['usuario_id' => $usuario->id, 'codigo_hash' => Hash::make($claro), 'estado_id' => Estado::idDe('codigo_respaldo', 'disponible')]);
        }
        ServicioAuditoria::registrar('sf_respaldo_generado', 'usuarios', $usuario->id);

        return $claros;
    }

    /** Pasa a 'usado' todos los codigos de respaldo disponibles (no se borran). */
    private function anularRespaldo(Usuario $usuario): void
    {
        CodigoRespaldo::where('usuario_id', $usuario->id)->where('estado_id', Estado::idDe('codigo_respaldo', 'disponible'))
            ->get()->each(function (CodigoRespaldo $c) {
                $c->forceFill(['usado_en' => now()])->save();
                $c->cambiarEstado('usado');
            });
    }

    /** Cuantos codigos de respaldo le quedan al usuario. */
    public function respaldoDisponible(Usuario $usuario): int
    {
        return CodigoRespaldo::where('usuario_id', $usuario->id)->where('estado_id', Estado::idDe('codigo_respaldo', 'disponible'))->count();
    }

    /**
     * Verifica el codigo del segundo paso del ingreso: primero el de la aplicacion (un codigo ya usado se rechaza)
     * y, si no coincide, un codigo de respaldo (que queda consumido). true si es valido.
     */
    public function verificarIngreso(Usuario $usuario, string $codigo): bool
    {
        $paso = Totp::verificar($usuario->totp_secreto, $codigo, $usuario->totp_ultimo_paso);
        if ($paso !== null) {
            $usuario->forceFill(['totp_ultimo_paso' => $paso])->save();

            return true;
        }
        $limpio = strtolower(trim($codigo));
        $disponibles = CodigoRespaldo::where('usuario_id', $usuario->id)->where('estado_id', Estado::idDe('codigo_respaldo', 'disponible'))->get();
        foreach ($disponibles as $respaldo) {
            if (Hash::check($limpio, $respaldo->codigo_hash)) {
                $respaldo->forceFill(['usado_en' => now()])->save();
                $respaldo->cambiarEstado('usado');
                ServicioAuditoria::registrar('sf_respaldo_usado', 'usuarios', $usuario->id);

                return true;
            }
        }

        return false;
    }

    /** Desactiva el segundo factor (clave perdida del telefono, baja voluntaria): limpia el secreto y consume los respaldos. */
    public function reiniciar(Usuario $usuario, string $motivo): void
    {
        $this->anularRespaldo($usuario);
        $usuario->forceFill(['totp_secreto' => null, 'totp_confirmado_en' => null, 'totp_ultimo_paso' => null])->save();
        ServicioAuditoria::registrar('sf_reiniciado', 'usuarios', $usuario->id, null, ['motivo' => $motivo]);
    }
}
