<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use Illuminate\Database\Seeder;

/** CUENTA CORRIENTE: permisos de ver y de exportar (Excel/PDF). Solo lectura. Idempotente. */
class CuentaCorrienteSeeder extends Seeder
{
    /** Registra los permisos y los concede (ver al operador; ver y exportar al gerente). */
    public function run(): void
    {
        RegistradorPermisos::registrar('cuenta_corriente', 'Cuenta corriente', 'activo', [
            'cuenta_corriente.ver' => 'Ver la cuenta corriente de los clientes (saldos y libro por cliente)',
            'cuenta_corriente.exportar' => 'Exportar la cuenta corriente a Excel y PDF',
        ]);
        RegistradorPermisos::conceder('operador', ['cuenta_corriente.ver']);
        RegistradorPermisos::conceder('gerente', ['cuenta_corriente.ver', 'cuenta_corriente.exportar']);
    }
}
