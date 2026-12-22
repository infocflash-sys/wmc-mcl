<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** DEVOLUCION DE ULD: estados y permisos. Idempotente. */
class UldDevolucionesSeeder extends Seeder
{
    /** Declara estados, transiciones y permisos. */
    public function run(): void
    {
        DeclaradorEstados::declarar('uld_devolucion', ['vigente' => 'Vigente', 'anulada' => 'Anulada'], [['vigente', 'anulada']], true, ['anulada']);
        DeclaradorEstados::declarar('uld_devolucion_uld', ['vigente' => 'Vigente'], [], false, []);
        DeclaradorEstados::declarar('uld_entrada_manual', ['vigente' => 'Vigente', 'anulada' => 'Anulada'], [['vigente', 'anulada']], true, ['anulada']);

        $permisos = ['aereo.uld_devoluciones.ver' => 'Ver las devoluciones de ULD', 'aereo.uld_devoluciones.modificar' => 'Registrar y anular devoluciones de ULD'];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.uld_devoluciones.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));
    }
}
