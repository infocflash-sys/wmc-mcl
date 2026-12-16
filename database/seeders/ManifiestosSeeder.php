<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/**
 * MANIFIESTOS Y SPLITS: maquinas de estado y permisos. Idempotente. Ejecutar despues de AereoSeeder.
 */
class ManifiestosSeeder extends Seeder
{
    /** Declara estados, transiciones y permisos del control de bolsas. */
    public function run(): void
    {
        // Manifiesto: una version nueva deja la anterior "reemplazado" (automatico, sin motivo). Las bolsas solo existen vigentes.
        DeclaradorEstados::declarar('manifiesto', ['vigente' => 'Vigente', 'reemplazado' => 'Reemplazado'], [['vigente', 'reemplazado']], false, ['reemplazado']);
        DeclaradorEstados::declarar('manifiesto_bolsa', ['vigente' => 'Vigente'], [], false);

        // Split: se cierra sin motivo; reabrir exige motivo.
        $split = ['abierto' => 'Abierto', 'cerrado' => 'Cerrado'];
        DeclaradorEstados::declarar('split', $split, [['abierto', 'cerrado']], false);
        DeclaradorEstados::declarar('split', $split, [['cerrado', 'abierto']], true);

        // Lectura: se anula (con motivo) cuando luego se retira a mano la bolsa.
        DeclaradorEstados::declarar('escaneo', ['vigente' => 'Vigente', 'anulado' => 'Anulado'], [['vigente', 'anulado']], true, ['anulado']);

        $permisos = [
            'aereo.manifiestos.ver' => 'Ver manifiestos de bolsas', 'aereo.manifiestos.crear' => 'Importar un manifiesto (Excel o CSV)',
            'aereo.splits.ver' => 'Ver splits (control de bolsas)', 'aereo.splits.crear' => 'Abrir un split sobre un manifiesto',
            'aereo.splits.modificar' => 'Escanear y retirar bolsas en un split abierto',
            'aereo.splits.cambiar_estado' => 'Cerrar y reabrir un split',
        ];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.manifiestos.ver', 'aereo.splits.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));
    }
}
