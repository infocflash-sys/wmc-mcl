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
        // Screening por AWB: lo calcula el sistema a partir de los certificados vigentes, por eso avanza y retrocede sin pedir motivo.
        $porAwb = ['pendiente' => 'Pendiente', 'parcial' => 'Parcial', 'completo' => 'Completo'];
        DeclaradorEstados::declarar('screening_awb', $porAwb, [['pendiente', 'parcial'], ['pendiente', 'completo'], ['parcial', 'completo'], ['parcial', 'pendiente'], ['completo', 'parcial'], ['completo', 'pendiente']], false, []);
        DeclaradorEstados::declarar('screening_certificado', ['vigente' => 'Vigente', 'reemplazado' => 'Reemplazado'], [['vigente', 'reemplazado']], true, ['reemplazado']);

        $permisos = [
            'aereo.screenings.ver' => 'Ver el screening de los bookings', 'aereo.screenings.modificar' => 'Registrar y actualizar el screening',
            'aereo.screenings.cambiar_estado' => 'Cambiar el estado del screening (reabrir o marcar error con motivo)',
        ];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.screenings.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));
    }
}
