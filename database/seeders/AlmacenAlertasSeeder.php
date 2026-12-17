<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** ALMACEN, alertas de almacenaje: estados de reglas, alertas y corridas, y permisos. Idempotente. */
class AlmacenAlertasSeeder extends Seeder
{
    /** Declara estados, transiciones y permisos. */
    public function run(): void
    {
        DeclaradorEstados::declarar('alm_alerta_regla', ['activa' => 'Activa', 'inactiva' => 'Inactiva'], [['activa', 'inactiva'], ['inactiva', 'activa']], true, []);
        DeclaradorEstados::declarar('alm_alerta', ['registrada' => 'Registrada', 'archivada' => 'Archivada'], [['registrada', 'archivada']], true, ['archivada']);
        DeclaradorEstados::declarar('alm_alerta_corrida', ['hecha' => 'Hecha', 'con_error' => 'Con error'], [], false, ['hecha', 'con_error']);

        RegistradorPermisos::registrar('almacen', 'Almacén', 'activo', [
            'almacen.alertas.ver' => 'Ver las alertas de almacenaje, sus reglas y corridas',
            'almacen.alertas.configurar' => 'Cambiar las reglas de alerta de almacenaje (tramos, habilitación)',
        ]);
        RegistradorPermisos::conceder('operador', ['almacen.alertas.ver']);
        RegistradorPermisos::conceder('gerente', ['almacen.alertas.ver', 'almacen.alertas.configurar']);
    }
}
