<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use Illuminate\Database\Seeder;

/** TRANSPORTE TERCERIZADO: estados de sus entidades y permisos por modulo. Idempotente. */
class TransporteTerciarizadoSeeder extends Seeder
{
    /** Declara estados (con y sin motivo) y permisos. */
    public function run(): void
    {
        $d = fn (string $e, array $est, array $libres, array $conMotivo, array $finales) => [
            DeclaradorEstados::declarar($e, $est, $libres, false, $finales), DeclaradorEstados::declarar($e, $est, $conMotivo, true, $finales),
        ];
        foreach (['trp_proveedor', 'trp_alias', 'trp_tarifa', 'trp_tarifa_regla'] as $e) {
            $d($e, ['activa' => 'Activa', 'inactiva' => 'Inactiva'], [], [['activa', 'inactiva'], ['inactiva', 'activa']], []);
        }
        $d('trp_cola', ['esperando' => 'Esperando', 'vinculada' => 'Vinculada a una orden', 'vencida' => 'Vencida'], [['esperando', 'vinculada'], ['esperando', 'vencida']], [], ['vinculada', 'vencida']);
        $d('trp_llegada', ['registrada' => 'Registrada', 'duplicada' => 'Duplicada'], [], [['registrada', 'duplicada']], ['duplicada']);
        $d('trp_factura', ['a_revisar' => 'A revisar', 'sin_dudas' => 'Sin dudas', 'confirmada' => 'Confirmada', 'anulada' => 'Anulada'], [['a_revisar', 'sin_dudas'], ['sin_dudas', 'confirmada']],
            [['a_revisar', 'anulada'], ['sin_dudas', 'anulada'], ['confirmada', 'anulada']], ['anulada']);
        $d('trp_factura_linea', ['vigente' => 'Vigente', 'anulada' => 'Anulada'], [], [['vigente', 'anulada']], ['anulada']);

        RegistradorPermisos::registrar('transporte', 'Transporte', 'activo', [
            'transporte.cola.ver' => 'Ver la cola de choferes', 'transporte.cola.operar' => 'Anunciar un chofer y vincularlo a una orden de entrega',
            'transporte.llegadas.ver' => 'Ver las llegadas de camiones', 'transporte.llegadas.operar' => 'Registrar una llegada o marcarla duplicada (con motivo)',
            'transporte.facturas.ver' => 'Ver las facturas de proveedores de transporte', 'transporte.facturas.cargar' => 'Cargar una factura de proveedor con sus líneas',
            'transporte.facturas.aprobar' => 'Marcar una factura sin dudas o confirmarla', 'transporte.facturas.anular' => 'Anular una factura (con motivo)',
            'transporte.tarifas.ver' => 'Ver proveedores y tarifas de transporte', 'transporte.tarifas.gestionar' => 'Cargar una tarifa nueva con su vigencia',
            'transporte.kpi.ver' => 'Ver el KPI de transporte (hechos de entrega y recogida, costo estimado)',
        ]);
        RegistradorPermisos::conceder('operador', ['transporte.cola.ver', 'transporte.cola.operar', 'transporte.llegadas.ver', 'transporte.llegadas.operar', 'transporte.facturas.ver', 'transporte.facturas.cargar',
            'transporte.tarifas.ver']);
        RegistradorPermisos::conceder('gerente', ['transporte.cola.ver', 'transporte.llegadas.ver', 'transporte.facturas.ver', 'transporte.facturas.aprobar', 'transporte.facturas.anular',
            'transporte.tarifas.ver', 'transporte.tarifas.gestionar', 'transporte.kpi.ver']);
    }
}
