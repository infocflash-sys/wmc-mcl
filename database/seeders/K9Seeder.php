<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** SERVICIO K9: estados y permisos del plan diario y de las facturas del proveedor. Idempotente. */
class K9Seeder extends Seeder
{
    /** Declara estados, transiciones y permisos. */
    public function run(): void
    {
        foreach (['k9_dia', 'k9_bloque'] as $e) {
            DeclaradorEstados::declarar($e, ['activo' => 'Activo', 'inactivo' => 'Quitado'], [['activo', 'inactivo']], true, ['inactivo']);
        }
        DeclaradorEstados::declarar('k9_factura', ['vigente' => 'Vigente', 'anulada' => 'Anulada'], [['vigente', 'anulada']], true, ['anulada']);
        DeclaradorEstados::declarar('k9_factura_linea', ['vigente' => 'Vigente'], [], false, []);

        $permisos = ['aereo.k9.ver' => 'Ver el plan diario K9 y las facturas del proveedor', 'aereo.k9.modificar' => 'Cargar días y franjas del plan K9'];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.k9.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));
    }
}
