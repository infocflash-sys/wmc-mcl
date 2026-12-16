<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Modulos\Aereo\Modelos\UldTipo;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/** ARMADO DE ULD: estados, permisos y un catalogo basico de tipos (PMC/PAG/PLA...) si esta vacio. Idempotente. */
class UldsSeeder extends Seeder
{
    /** Declara estados, transiciones, permisos y tipos base. */
    public function run(): void
    {
        $act = ['activo' => 'Activo', 'inactivo' => 'Inactivo'];
        DeclaradorEstados::declarar('uld_tipo', $act, [['inactivo', 'activo']], false, []);
        DeclaradorEstados::declarar('uld_tipo', $act, [['activo', 'inactivo']], true, []);
        $u = ['abierta' => 'Abierta', 'cerrada' => 'Cerrada'];
        DeclaradorEstados::declarar('uld', $u, [['abierta', 'cerrada']], false, []);
        DeclaradorEstados::declarar('uld', $u, [['cerrada', 'abierta']], true, []);
        DeclaradorEstados::declarar('uld_guia', ['activa' => 'Activa', 'inactiva' => 'Quitada'], [['activa', 'inactiva']], true, ['inactiva']);

        $permisos = ['aereo.ulds.ver' => 'Ver las ULD armadas', 'aereo.ulds.modificar' => 'Armar ULD: crear, cargar y quitar guías, cerrar y reabrir'];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.ulds.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));

        // Tipos base (solo si el catalogo esta vacio; la conciliacion trae los 16 reales de la referencia).
        if (! UldTipo::exists()) {
            foreach ([['PMC', 'LD', 4500, 120], ['PAG', 'MD', 4500, 110], ['PLA', 'LD', 2000, 70]] as [$c, $cub, $max, $tara]) {
                UldTipo::create(['codigo' => $c, 'cubierta' => $cub, 'peso_maximo_kg' => $max, 'tara_kg' => $tara, 'estado_id' => Estado::idDe('uld_tipo', 'activo')]);
            }
        }
    }
}
