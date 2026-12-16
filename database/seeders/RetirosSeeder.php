<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/**
 * RETIROS: maquinas de estado, numeracion `retiro` (PU-0000001) y permisos. Idempotente.
 * Ejecutar despues de ConfiguracionSeeder (necesita el estado `numeracion/activo`) y de AereoSeeder (modulo aereo registrado).
 */
class RetirosSeeder extends Seeder
{
    /** Declara estados, transiciones, numeracion y permisos del modulo de retiros. */
    public function run(): void
    {
        // ORDEN DE RETIRO: se completa sin motivo; reabrir o cancelar exigen motivo (queda en el historial).
        $orden = ['borrador' => 'Borrador', 'completo' => 'Completo', 'cancelado' => 'Cancelado'];
        DeclaradorEstados::declarar('retiro', $orden, [['borrador', 'completo']], false, ['cancelado']);
        DeclaradorEstados::declarar('retiro', $orden, [['completo', 'borrador'], ['borrador', 'cancelado'], ['completo', 'cancelado']], true, ['cancelado']);

        // LINEA: solo se anula (con motivo); nunca se borra.
        DeclaradorEstados::declarar('retiro_linea', ['vigente' => 'Vigente', 'anulada' => 'Anulada'], [['vigente', 'anulada']], true, ['anulada']);

        Numeracion::firstOrCreate(['codigo' => 'retiro'], [
            'nombre' => 'Orden de retiro', 'descripcion' => 'Numero de las ordenes de retiro de carga (PU).', 'prefijo' => 'PU-',
            'longitud' => 7, 'siguiente_numero' => 1, 'estado_id' => Estado::idDe('numeracion', 'activo'),
        ]);

        $permisos = [
            'aereo.retiros.ver' => 'Ver ordenes de retiro', 'aereo.retiros.crear' => 'Crear ordenes de retiro',
            'aereo.retiros.modificar' => 'Modificar una orden de retiro y sus lineas mientras es borrador',
            'aereo.retiros.cambiar_estado' => 'Completar, reabrir o cancelar una orden de retiro y anular lineas',
        ];
        RegistradorPermisos::registrar('aereo', 'Carga aérea', 'activo', $permisos);
        RegistradorPermisos::conceder('gerente', ['aereo.retiros.ver']);
        RegistradorPermisos::conceder('operador', array_keys($permisos));
    }
}
