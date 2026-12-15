<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Modulo;
use App\Modulos\Administracion\Modelos\Permiso;
use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Modulos, roles, permisos y el primer usuario administrador.
 * Idempotente (firstOrCreate): repetirlo no duplica ni borra nada.
 */
class AccesoSeeder extends Seeder
{
    /**
     * Crea los modulos, los permisos de administracion, los roles base (administrador, gerente,
     * operador, cliente) y el primer usuario administrador con clave aleatoria, que se muestra una
     * sola vez en consola.
     */
    public function run(): void
    {
        // Modulos: solo 'administracion' esta construido; el resto queda 'planificado' hasta su fase.
        $modulos = [
            'administracion' => ['Administracion', 'activo'],
            'aereo' => ['Carga aerea', 'planificado'],
            'almacen' => ['Almacen', 'planificado'],
            'maritimo' => ['Maritimo', 'planificado'],
        ];
        foreach ($modulos as $codigo => [$nombre, $estado]) {
            Modulo::firstOrCreate(['codigo' => $codigo], ['nombre' => $nombre, 'estado_id' => Estado::idDe('modulo', $estado)]);
        }
        $administracion = Modulo::where('codigo', 'administracion')->firstOrFail();

        // Permisos del modulo Administracion (codigo = modulo.recurso.accion).
        $permisos = [
            'administracion.usuarios.ver' => 'Ver usuarios',
            'administracion.usuarios.crear' => 'Crear usuarios',
            'administracion.usuarios.modificar' => 'Modificar usuarios',
            'administracion.usuarios.cambiar_estado' => 'Activar / desactivar / bloquear usuarios',
            'administracion.usuarios.resetear_clave' => 'Resetear la clave de otros usuarios (genera una clave temporal)',
            'administracion.usuarios.asignar_roles' => 'Asignar y quitar roles a usuarios',
            'administracion.roles.ver' => 'Ver roles y permisos',
            'administracion.roles.crear' => 'Crear roles',
            'administracion.roles.modificar' => 'Modificar nombre y descripcion de roles',
            'administracion.roles.asignar_permisos' => 'Asignar y quitar permisos a los roles',
            'administracion.roles.cambiar_estado' => 'Activar / desactivar roles',
            'administracion.estados.ver' => 'Ver estados y transiciones',
            'administracion.estados.crear' => 'Crear estados',
            'administracion.estados.modificar' => 'Modificar y activar/desactivar estados',
            'administracion.estados.transiciones' => 'Administrar las transiciones permitidas entre estados',
            'administracion.auditoria.ver' => 'Consultar la auditoria de movimientos',
        ];
        foreach ($permisos as $codigo => $nombre) {
            Permiso::firstOrCreate(
                ['codigo' => $codigo],
                ['modulo_id' => $administracion->id, 'nombre' => $nombre, 'estado_id' => Estado::idDe('permiso', 'activo')],
            );
        }

        // Roles base tomados de la plataforma de referencia (MCL): administrador, gerente, operador, cliente.
        $roles = [
            'administrador' => ['Administrador', 'Acceso total a la administracion del sistema'],
            'gerente' => ['Gerente', 'Consulta de usuarios y de la auditoria'],
            'operador' => ['Operador', 'Opera los modulos de negocio (se completa en cada fase)'],
            'cliente' => ['Cliente', 'Acceso externo restringido a sus propios datos (se completa en cada fase)'],
        ];
        foreach ($roles as $codigo => [$nombre, $descripcion]) {
            Rol::firstOrCreate(
                ['codigo' => $codigo],
                ['nombre' => $nombre, 'descripcion' => $descripcion, 'estado_id' => Estado::idDe('rol', 'activo')],
            );
        }

        // Administrador: todos los permisos. Gerente: solo lectura de usuarios y auditoria.
        $admin = Rol::where('codigo', 'administrador')->firstOrFail();
        foreach (Permiso::all() as $permiso) {
            $admin->otorgarPermiso($permiso);
        }
        $gerente = Rol::where('codigo', 'gerente')->firstOrFail();
        foreach (['administracion.usuarios.ver', 'administracion.auditoria.ver'] as $codigo) {
            $gerente->otorgarPermiso(Permiso::where('codigo', $codigo)->firstOrFail());
        }

        // Primer usuario administrador. La clave se genera al azar y se muestra UNA vez en consola.
        if (! Usuario::where('email', 'admin@wmsmcl.local')->exists()) {
            $clave = Str::password(14, symbols: false);
            $usuario = Usuario::create([
                'nombre' => 'Administrador',
                'email' => 'admin@wmsmcl.local',
                'clave' => $clave,
                'estado_id' => Estado::idDe('usuario', 'activo'),
            ]);
            $usuario->asignarRol($admin);
            $this->command?->warn("Usuario inicial: admin@wmsmcl.local  /  clave: {$clave}  (cambiela y guardela, no se vuelve a mostrar)");
        }
    }
}
