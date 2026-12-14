<?php

namespace App\Nucleo\Acceso;

use App\Modulos\Administracion\Modelos\Modulo;
use App\Modulos\Administracion\Modelos\Permiso;
use App\Modulos\Administracion\Modelos\Rol;
use App\Nucleo\Estados\Estado;

/**
 * Ayuda para que cada modulo registre sus permisos en su propio seeder (estructura evolutiva).
 * Es idempotente: se puede ejecutar varias veces sin duplicar ni borrar nada.
 *
 * Uso:
 *   RegistradorPermisos::registrar('maestros', 'Maestros', 'activo', ['maestros.clientes.ver' => 'Ver clientes']);
 *   RegistradorPermisos::conceder('gerente', ['maestros.clientes.ver']);
 */
class RegistradorPermisos
{
    /**
     * Crea (si no existe) el modulo y sus permisos, y se los da SIEMPRE al rol administrador.
     *
     * @param array<string,string> $permisos codigo => nombre
     */
    public static function registrar(string $codigoModulo, string $nombreModulo, string $estadoModulo, array $permisos): Modulo
    {
        $modulo = Modulo::firstOrCreate(
            ['codigo' => $codigoModulo],
            ['nombre' => $nombreModulo, 'estado_id' => Estado::idDe('modulo', $estadoModulo)],
        );

        foreach ($permisos as $codigo => $nombre) {
            Permiso::firstOrCreate(
                ['codigo' => $codigo],
                ['modulo_id' => $modulo->id, 'nombre' => $nombre, 'estado_id' => Estado::idDe('permiso', 'activo')],
            );
        }

        self::conceder('administrador', array_keys($permisos));

        return $modulo;
    }

    /** Da a un rol los permisos indicados (por codigo). */
    public static function conceder(string $codigoRol, array $codigosPermiso): void
    {
        $rol = Rol::where('codigo', $codigoRol)->firstOrFail();

        foreach ($codigosPermiso as $codigo) {
            $rol->otorgarPermiso(Permiso::where('codigo', $codigo)->firstOrFail());
        }
    }
}
