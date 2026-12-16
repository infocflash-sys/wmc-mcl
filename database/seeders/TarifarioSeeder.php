<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** TARIFARIO: estados de conceptos, tarifas y datos de facturacion, y permisos. Idempotente. */
class TarifarioSeeder extends Seeder
{
    /** Declara estados, transiciones y permisos del tarifario. */
    public function run(): void
    {
        $act = ['activo' => 'Activo', 'inactivo' => 'Inactivo'];
        foreach (['tarifa_concepto', 'cliente_facturacion'] as $entidad) {
            DeclaradorEstados::declarar($entidad, $act, [['inactivo', 'activo']], false, []);
            DeclaradorEstados::declarar($entidad, $act, [['activo', 'inactivo']], true, []);
        }
        // La version vigente pasa a reemplazada al abrir una nueva (final: no vuelve).
        DeclaradorEstados::declarar('tarifa_cliente', ['vigente' => 'Vigente', 'reemplazada' => 'Reemplazada'], [['vigente', 'reemplazada']], false, ['reemplazada']);

        $permisos = ['aereo.tarifario.ver' => 'Ver el tarifario y los datos de facturacion', 'aereo.tarifario.modificar' => 'Cambiar tarifas, conceptos y datos de facturacion'];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.tarifario.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));
    }
}
