<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Estados\DeclaradorEstados;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/** ALMACEN, servicios de bodega: estados de orden, servicio, entrega y demas; numeracion de la orden de entrega; permisos. Idempotente. */
class AlmacenServiciosSeeder extends Seeder
{
    /** Declara estados, transiciones, numeracion y permisos. */
    public function run(): void
    {
        $o = ['solicitada' => 'Solicitada', 'ingresada' => 'Ingresada', 'recibida' => 'Recibida', 'en_proceso' => 'En proceso', 'completada' => 'Completada', 'facturada' => 'Facturada', 'anulada' => 'Anulada'];
        $adelante = [['solicitada', 'ingresada'], ['solicitada', 'recibida'], ['ingresada', 'recibida'], ['ingresada', 'en_proceso'], ['recibida', 'en_proceso'], ['recibida', 'completada'], ['en_proceso', 'completada'], ['completada', 'facturada']];
        DeclaradorEstados::declarar('alm_servicio_orden', $o, $adelante, false, ['anulada', 'facturada']);
        DeclaradorEstados::declarar('alm_servicio_orden', $o, [['solicitada', 'anulada'], ['ingresada', 'anulada'], ['recibida', 'anulada'], ['en_proceso', 'anulada'], ['completada', 'anulada']], true, ['anulada', 'facturada']);

        $i = ['pendiente' => 'Pendiente', 'en_proceso' => 'En proceso', 'completado' => 'Completado', 'anulado' => 'Anulado'];
        DeclaradorEstados::declarar('alm_servicio_item', $i, [['pendiente', 'en_proceso'], ['pendiente', 'completado'], ['en_proceso', 'completado']], false, ['anulado']);
        DeclaradorEstados::declarar('alm_servicio_item', $i, [['pendiente', 'anulado'], ['en_proceso', 'anulado']], true, ['anulado']);
        $e = ['activa' => 'Activa', 'completa' => 'Completa', 'entregada' => 'Entregada'];
        DeclaradorEstados::declarar('alm_servicio_entrega', $e, [['activa', 'completa'], ['activa', 'entregada'], ['completa', 'entregada']], false, ['entregada']);
        DeclaradorEstados::declarar('alm_servicio_awb', ['activo' => 'Activo', 'anulado' => 'Anulado'], [['activo', 'anulado']], true, ['anulado']);
        DeclaradorEstados::declarar('alm_servicio_inspeccion', ['registrada' => 'Registrada'], [], false, []);
        DeclaradorEstados::declarar('alm_servicio_documento', ['activo' => 'Activo', 'quitado' => 'Quitado'], [['activo', 'quitado']], true, ['quitado']);

        Numeracion::firstOrCreate(['codigo' => 'servicio_entrega'], [
            'nombre' => 'Orden de entrega de servicios de bodega', 'descripcion' => 'Numero de las ordenes de entrega (DO) de servicios de bodega.', 'prefijo' => 'WS-DO-',
            'longitud' => 5, 'siguiente_numero' => 1, 'estado_id' => Estado::idDe('numeracion', 'activo'),
        ]);

        RegistradorPermisos::registrar('almacen', 'Almacén', 'activo', [
            'almacen.servicios.ver' => 'Ver las órdenes de servicio de bodega', 'almacen.servicios.crear' => 'Crear órdenes de servicio y sus servicios',
            'almacen.servicios.operar' => 'Avanzar la orden, completar servicios, registrar inspecciones y entregas', 'almacen.servicios.anular' => 'Anular una orden o un servicio (con motivo)',
        ]);
        RegistradorPermisos::conceder('operador', ['almacen.servicios.ver', 'almacen.servicios.crear', 'almacen.servicios.operar']);
        RegistradorPermisos::conceder('gerente', ['almacen.servicios.ver', 'almacen.servicios.anular']);
    }
}
