<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** CARGOS (liquidacion previa): estados pendiente -> facturado | descartado (con motivo) y permisos. Idempotente. */
class CargosSeeder extends Seeder
{
    /** Declara estados, transiciones y permisos de los cargos. */
    public function run(): void
    {
        $e = ['pendiente' => 'Pendiente de facturar', 'facturado' => 'Facturado', 'descartado' => 'Descartado'];
        DeclaradorEstados::declarar('cargo', $e, [['pendiente', 'facturado']], false, ['facturado', 'descartado']);
        DeclaradorEstados::declarar('cargo', $e, [['pendiente', 'descartado']], true, ['facturado', 'descartado']);

        $permisos = ['aereo.cargos.ver' => 'Ver los cargos pendientes de facturar', 'aereo.cargos.descartar' => 'Descartar un cargo pendiente (con motivo)'];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.cargos.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));
    }
}
