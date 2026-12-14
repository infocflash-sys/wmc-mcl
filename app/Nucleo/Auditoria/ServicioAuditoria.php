<?php

namespace App\Nucleo\Auditoria;

use Illuminate\Support\Facades\Auth;

/**
 * Punto unico para escribir en la bitacora de auditoria.
 * Completa solo, quien lo hizo, desde donde (IP, navegador) y en que pantalla.
 */
class ServicioAuditoria
{
    /**
     * Registra un movimiento.
     *
     * @param string      $evento     crear, modificar, cambio_estado, login, login_fallido, logout, asignar_rol...
     * @param string      $entidad    tabla afectada (ej. 'usuarios')
     * @param int|null    $entidadId  id del elemento afectado
     * @param array|null  $anteriores valores antes del cambio
     * @param array|null  $nuevos     valores despues del cambio
     * @param string|null $motivo     razon declarada del movimiento
     * @param int|null    $usuarioId  fuerza el autor (ej. en login, cuando aun no hay sesion)
     */
    public static function registrar(
        string $evento,
        string $entidad,
        ?int $entidadId = null,
        ?array $anteriores = null,
        ?array $nuevos = null,
        ?string $motivo = null,
        ?int $usuarioId = null,
    ): RegistroAuditoria {
        $peticion = app()->bound('request') ? request() : null;

        return RegistroAuditoria::create([
            'usuario_id' => $usuarioId ?? Auth::id(),
            'evento' => $evento,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'valores_anteriores' => $anteriores,
            'valores_nuevos' => $nuevos,
            'motivo' => $motivo,
            'direccion_ip' => $peticion?->ip(),
            'agente_usuario' => $peticion ? mb_substr((string) $peticion->userAgent(), 0, 255) : null,
            'ruta' => $peticion && ! app()->runningInConsole() ? mb_substr($peticion->path(), 0, 255) : null,
        ]);
    }
}
