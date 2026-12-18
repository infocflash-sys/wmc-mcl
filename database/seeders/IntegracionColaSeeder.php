<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** COLA DE INTEGRACIONES: estados de la tarea y permisos (ver, resolver). Idempotente. */
class IntegracionColaSeeder extends Seeder
{
    /** Declara estados, transiciones y permisos. */
    public function run(): void
    {
        $est = ['reintentando' => 'Reintentando', 'manual' => 'Resolución manual', 'resuelta' => 'Resuelta', 'descartada' => 'Descartada'];
        DeclaradorEstados::declarar('integracion_tarea', $est, [['reintentando', 'manual'], ['reintentando', 'resuelta']], false, ['descartada']);
        DeclaradorEstados::declarar('integracion_tarea', $est, [['manual', 'resuelta'], ['manual', 'descartada'], ['reintentando', 'descartada'], ['resuelta', 'reintentando'], ['descartada', 'reintentando']], true, ['descartada']);
        RegistradorPermisos::registrar('administracion', 'Administración', 'activo', ['administracion.integraciones.ver' => 'Ver la cola de integraciones con problemas', 'administracion.integraciones.resolver' => 'Resolver o descartar una tarea de integración (con motivo)']);
        RegistradorPermisos::conceder('gerente', ['administracion.integraciones.ver', 'administracion.integraciones.resolver']);
        RegistradorPermisos::conceder('operador', ['administracion.integraciones.ver']);
    }
}
