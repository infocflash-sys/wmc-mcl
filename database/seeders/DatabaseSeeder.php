<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder principal. El orden importa: primero los estados, que usan todos los demas datos.
 * Cada modulo nuevo agrega aqui su propio seeder.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Ejecuta los seeders en orden de dependencia: estados, transiciones, acceso, configuracion,
     * maestros, aereo, correcciones y clientes externos.
     */
    public function run(): void
    {
        $this->call([
            EstadosSeeder::class,
            TransicionesSeeder::class,
            AccesoSeeder::class,
            ConfiguracionSeeder::class,
            MaestrosSeeder::class,
            AereoSeeder::class,
            HoldsSeeder::class,
            RetirosSeeder::class,
            ManifiestosSeeder::class,
            PedidosRetiroSeeder::class,
            ScreeningsSeeder::class,
            TransporteSeeder::class,
            TarifarioSeeder::class,
            CargosSeeder::class,
            UldsSeeder::class,
            AlmacenSeeder::class,
            AlmacenDocumentosSeeder::class,
            AlmacenAlertasSeeder::class,
            AlmacenServiciosSeeder::class,
            ReglasCargosSeeder::class,
            UldDevolucionesSeeder::class,
            K9Seeder::class,
            OrdenesEntregaSeeder::class,
            CorreccionesSeeder::class,
            MantenimientoSeeder::class,
            ClientesExternosSeeder::class,
            PortalClientesSeeder::class,
            AviancaSeeder::class,
            AlmacenTarifarioSeeder::class,
            TransporteTerciarizadoSeeder::class,
            ProgramaCamionesSeeder::class,
            AereoLiquidacionesSeeder::class,
            IntegracionColaSeeder::class,
            MantenimientoAmpliadoSeeder::class,
            CuentaCorrienteSeeder::class,
            SegundoFactorSeeder::class,
            ScreeningCorreosSeeder::class,
            VentasSeeder::class,
            SplitGuiasSeeder::class,
        ]);
    }
}
