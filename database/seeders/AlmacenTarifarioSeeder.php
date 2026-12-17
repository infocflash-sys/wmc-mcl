<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/** ALMACEN Y SERVICIOS DE BODEGA, tarifario y liquidacion: estados, numeraciones y permisos. Idempotente. */
class AlmacenTarifarioSeeder extends Seeder
{
    /** Declara estados (con y sin motivo), numeraciones y permisos. */
    public function run(): void
    {
        $d = fn (string $e, array $est, array $libres, array $conMotivo, array $finales) => [
            DeclaradorEstados::declarar($e, $est, $libres, false, $finales), DeclaradorEstados::declarar($e, $est, $conMotivo, true, $finales),
        ];
        $activa = ['activa' => 'Activa', 'inactiva' => 'Inactiva'];
        foreach (['alm_tarifa', 'alm_tarifa_cliente', 'alm_config_facturacion', 'alm_srv_tarifa', 'alm_srv_tarifa_cliente'] as $e) {
            $d($e, $activa, [], [['activa', 'inactiva'], ['inactiva', 'activa']], []);
        }
        $d('alm_liquidacion', ['borrador' => 'Borrador', 'emitida' => 'Emitida', 'anulada' => 'Anulada'], [['borrador', 'emitida']], [['borrador', 'anulada'], ['emitida', 'anulada']], ['anulada']);
        $d('alm_cargo', ['pendiente' => 'Pendiente', 'liquidado' => 'Liquidado', 'anulado' => 'Anulado'], [['pendiente', 'liquidado']], [['pendiente', 'anulado'], ['liquidado', 'pendiente']], ['anulado']);
        $d('alm_srv_cargo', ['pendiente' => 'Pendiente', 'liquidado' => 'Liquidado', 'pagado' => 'Pagado', 'anulado' => 'Anulado'], [['pendiente', 'liquidado'], ['liquidado', 'pagado']],
            [['pendiente', 'anulado'], ['liquidado', 'pendiente']], ['anulado']);
        $d('alm_srv_liquidacion', ['borrador' => 'Borrador', 'emitida' => 'Emitida', 'pagada' => 'Pagada', 'anulada' => 'Anulada'], [['borrador', 'emitida'], ['emitida', 'pagada']],
            [['borrador', 'anulada'], ['emitida', 'anulada']], ['anulada']);
        $d('alm_srv_liq_linea', ['vigente' => 'Vigente', 'anulada' => 'Anulada'], [], [['vigente', 'anulada']], ['anulada']);

        // Las series continuan las de la referencia (MCL-0000106 y WS-INV-0091 son los ultimos numeros usados alla).
        Numeracion::firstOrCreate(['codigo' => 'alm_liquidacion'], ['nombre' => 'Liquidación de almacén', 'descripcion' => 'Número de las liquidaciones de almacén por despacho.', 'prefijo' => 'MCL-',
            'longitud' => 7, 'siguiente_numero' => 107, 'estado_id' => Estado::idDe('numeracion', 'activo')]);
        Numeracion::firstOrCreate(['codigo' => 'alm_srv_liquidacion'], ['nombre' => 'Liquidación de servicios de bodega', 'descripcion' => 'Número de las liquidaciones de órdenes de servicio.', 'prefijo' => 'WS-INV-',
            'longitud' => 4, 'siguiente_numero' => 92, 'estado_id' => Estado::idDe('numeracion', 'activo')]);

        RegistradorPermisos::registrar('almacen', 'Almacén', 'activo', [
            'almacen.tarifas.ver' => 'Ver el tarifario de almacén y de servicios de bodega', 'almacen.tarifas.gestionar' => 'Cambiar precios del tarifario y las excepciones por cliente',
            'almacen.cargos.ver' => 'Ver los cargos de almacén y de servicios de bodega', 'almacen.cargos.crear' => 'Generar cargos desde el tarifario o cargar uno manual',
            'almacen.cargos.anular' => 'Anular un cargo (con motivo)', 'almacen.liquidaciones.ver' => 'Ver las liquidaciones de almacén y de bodega',
            'almacen.liquidaciones.generar' => 'Armar una liquidación con cargos pendientes', 'almacen.liquidaciones.aprobar' => 'Emitir una liquidación y registrar su cobro (bodega)',
            'almacen.liquidaciones.anular' => 'Anular una liquidación (con motivo)',
        ]);
        RegistradorPermisos::conceder('operador', ['almacen.tarifas.ver', 'almacen.cargos.ver', 'almacen.cargos.crear', 'almacen.liquidaciones.ver', 'almacen.liquidaciones.generar']);
        RegistradorPermisos::conceder('gerente', ['almacen.tarifas.ver', 'almacen.tarifas.gestionar', 'almacen.cargos.ver', 'almacen.cargos.anular', 'almacen.liquidaciones.ver',
            'almacen.liquidaciones.aprobar', 'almacen.liquidaciones.anular']);
    }
}
