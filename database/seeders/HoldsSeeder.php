<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/**
 * HOLDS de carga (retencion por la autoridad) y DOCUMENTOS con versiones: maquinas de estado y permisos.
 * Idempotente. Ejecutar despues de AereoSeeder (necesita el modulo aereo registrado).
 */
class HoldsSeeder extends Seeder
{
    /** Declara los estados de documento y de hold, y registra y reparte los permisos. */
    public function run(): void
    {
        // DOCUMENTO: cada version nueva deja la anterior como reemplazada (sin motivo: es automatico).
        DeclaradorEstados::declarar('documento', ['vigente' => 'Vigente', 'reemplazado' => 'Reemplazado'], [['vigente', 'reemplazado']], false, ['reemplazado']);

        // HOLD: informado -> foto_tomada -> (pendiente_instruccion) -> completado. Reabrir un completado exige motivo.
        $hold = ['informado' => 'Informado', 'foto_tomada' => 'Foto tomada', 'pendiente_instruccion' => 'Pendiente de instrucción', 'completado' => 'Completado'];
        DeclaradorEstados::declarar('hold', $hold, [
            ['informado', 'foto_tomada'], ['informado', 'pendiente_instruccion'], ['foto_tomada', 'pendiente_instruccion'],
            ['foto_tomada', 'completado'], ['pendiente_instruccion', 'completado'],
        ], false);
        DeclaradorEstados::declarar('hold', $hold, [['completado', 'foto_tomada']], true);

        $permisos = [
            'aereo.holds.ver' => 'Ver holds de carga', 'aereo.holds.crear' => 'Informar un hold de carga',
            'aereo.holds.modificar' => 'Cargar la foto y los datos de un hold',
            'aereo.holds.cambiar_estado' => 'Cambiar el estado de un hold (instruccion, liberacion, reapertura)',
        ];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.holds.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));
    }
}
