<?php

namespace Database\Seeders;

use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** EMPRESAS DE TRANSPORTE: estados activo/inactivo (inactivar exige motivo). Idempotente. */
class TransporteSeeder extends Seeder
{
    /** Declara los estados del maestro. */
    public function run(): void
    {
        DeclaradorEstados::declarar('empresa_transporte', ['activo' => 'Activa', 'inactivo' => 'Inactiva'], [['inactivo', 'activo']], false, []);
        DeclaradorEstados::declarar('empresa_transporte', ['activo' => 'Activa', 'inactivo' => 'Inactiva'], [['activo', 'inactivo']], true, []);
    }
}
