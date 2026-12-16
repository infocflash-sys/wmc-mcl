<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** SCREENING: estados (pendiente -> parcial -> completo; error y reapertura con motivo) y permisos. Idempotente. */
class ScreeningsSeeder extends Seeder
{
    /** Declara estados, transiciones y permisos del screening del booking. */
    public function run(): void
    {
        $e = ['pendiente' => 'Pendiente', 'parcial' => 'Parcial', 'completo' => 'Completo', 'error' => 'Con error'];
        DeclaradorEstados::declarar('screening', $e, [['pendiente', 'parcial'], ['pendiente', 'completo'], ['parcial', 'completo']], false, []);
        DeclaradorEstados::declarar('screening', $e, [['pendiente', 'error'], ['parcial', 'error'], ['error', 'pendiente'], ['completo', 'parcial'], ['completo', 'pendiente']], true, []);

        $permisos = [
            'aereo.screenings.ver' => 'Ver el screening de los bookings', 'aereo.screenings.modificar' => 'Registrar y actualizar el screening',
            'aereo.screenings.cambiar_estado' => 'Cambiar el estado del screening (reabrir o marcar error con motivo)',
        ];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.screenings.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));
    }
}
