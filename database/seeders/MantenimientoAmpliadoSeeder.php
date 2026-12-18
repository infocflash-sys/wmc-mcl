<?php

namespace Database\Seeders;

use App\Nucleo\Acceso\RegistradorPermisos;
use App\Nucleo\Correcciones\PuntoNoRetorno;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;

/**
 * MANTENIMIENTO AMPLIADO (pedido del usuario 2026-12-18: "no dejar parciales"): la correccion controlada llega a almacen, Avianca, transporte
 * tercerizado, liquidaciones, ULD, ordenes de entrega y K9. Registra los permisos de corregir y forzar estado, se los da al rol mantenimiento y
 * siembra los puntos de no retorno (SUPUESTOS editables en Administracion): lo anulado, cerrado, despachado o cobrado ya no se corrige.
 * Idempotente.
 */
class MantenimientoAmpliadoSeeder extends Seeder
{
    /** Recursos nuevos: modulo => [recurso => descripcion]. Cada uno recibe `.corregir` y `.forzar_estado`. */
    private const RECURSOS = [
        'almacen' => ['recibos' => 'un recibo de almacén o sus líneas', 'despachos' => 'un despacho en contenedor', 'servicios' => 'una orden de servicio de bodega o su entrega', 'liquidaciones' => 'una liquidación de almacén o de servicios'],
        'avianca' => ['operacion' => 'un vuelo, guía o pallet de Avianca', 'liquidaciones' => 'una liquidación de Avianca'],
        'transporte' => ['facturas' => 'una factura de proveedor de transporte', 'llegadas' => 'una llegada de camión'],
        'aereo' => ['ordenes_entrega' => 'una orden de entrega', 'ulds' => 'una ULD armada', 'uld_devoluciones' => 'una devolución de ULD', 'k9' => 'una factura K9', 'liquidaciones' => 'una liquidación aérea'],
    ];

    /** Permisos de lectura que el rol necesita para abrir las fichas de lo que corrige. */
    private const VER = ['almacen.recibos.ver', 'almacen.despachos.ver', 'almacen.servicios.ver', 'avianca.operacion.ver', 'avianca.liquidaciones.ver', 'transporte.facturas.ver', 'transporte.llegadas.ver',
        'aereo.ordenes_entrega.ver', 'aereo.ulds.ver', 'aereo.uld_devoluciones.ver', 'aereo.k9.ver', 'aereo.liquidaciones.ver'];

    /** Registra permisos, los concede al rol y siembra las reglas. */
    public function run(): void
    {
        $nuevos = [];
        foreach (self::RECURSOS as $modulo => $recursos) {
            $permisos = [];
            foreach ($recursos as $recurso => $texto) {
                $permisos["{$modulo}.{$recurso}.corregir"] = "Corregir datos de {$texto} (contingencia)";
                $permisos["{$modulo}.{$recurso}.forzar_estado"] = "Forzar el estado de {$texto} fuera del circuito";
            }
            RegistradorPermisos::registrar($modulo, ucfirst($modulo), 'activo', $permisos);
            $nuevos = array_merge($nuevos, array_keys($permisos));
        }
        RegistradorPermisos::conceder('mantenimiento', array_merge($nuevos, self::VER));

        // [entidad corregible, entidad de la que se mira el estado, estado bloqueante, mensaje]
        $cerrado = 'no admite correcciones';
        foreach ([
            ['recibo', 'alm_recibo', 'despachado', "El recibo ya fue despachado: {$cerrado}."], ['recibo', 'alm_recibo', 'cancelado', "El recibo está cancelado: {$cerrado}."], ['recibo', 'alm_recibo', 'fusionado', "El recibo fue fusionado en otro: corrija el vigente."],
            ['recibo_linea', 'alm_recibo', 'despachado', "El recibo ya fue despachado: no se corrigen sus líneas."], ['recibo_linea', 'alm_recibo', 'cancelado', "El recibo está cancelado: no se corrigen sus líneas."], ['recibo_linea', 'alm_recibo', 'fusionado', "El recibo fue fusionado: no se corrigen sus líneas."],
            ['despacho', 'alm_despacho', 'salido', "El contenedor ya salió: {$cerrado}."], ['despacho', 'alm_despacho', 'cancelado', "El despacho está cancelado: {$cerrado}."],
            ['servicio_orden', 'alm_servicio_orden', 'facturada', "La orden ya está facturada: {$cerrado}."], ['servicio_orden', 'alm_servicio_orden', 'anulada', "La orden está anulada: {$cerrado}."],
            ['servicio_entrega', 'alm_servicio_entrega', 'entregada', "La entrega ya fue realizada: {$cerrado}."],
            ['alm_liquidacion', 'alm_liquidacion', 'anulada', "La liquidación está anulada: {$cerrado}."], ['srv_liquidacion', 'alm_srv_liquidacion', 'anulada', "La liquidación está anulada: {$cerrado}."], ['srv_liquidacion', 'alm_srv_liquidacion', 'pagada', "La liquidación ya está pagada: {$cerrado}."],
            ['avi_vuelo', 'avi_vuelo', 'despachado', "El vuelo ya fue despachado: {$cerrado}."], ['avi_vuelo', 'avi_vuelo', 'cancelado', "El vuelo está cancelado: {$cerrado}."],
            ['avi_guia', 'avi_guia', 'retirada', "La guía fue retirada del vuelo: {$cerrado}."], ['avi_guia', 'avi_vuelo', 'despachado', "El vuelo ya fue despachado: no se corrigen sus guías."], ['avi_guia', 'avi_vuelo', 'cancelado', "El vuelo está cancelado: {$cerrado}."],
            ['avi_pallet_tag', 'avi_pallet_tag', 'duplicado', "El pallet tag está marcado como duplicado: {$cerrado}."], ['avi_pallet_tag', 'avi_vuelo', 'despachado', "El vuelo ya fue despachado: no se corrigen sus pallets."], ['avi_pallet_tag', 'avi_vuelo', 'cancelado', "El vuelo está cancelado: {$cerrado}."],
            ['avi_liquidacion', 'avi_liquidacion', 'anulada', "La liquidación está anulada: {$cerrado}."],
            ['trp_factura', 'trp_factura', 'anulada', "La factura está anulada: {$cerrado}."], ['trp_llegada', 'trp_llegada', 'duplicada', "La llegada está marcada como duplicada: {$cerrado}."],
            ['orden_entrega', 'orden_entrega', 'despachada', "La orden ya fue despachada: {$cerrado}."],
            ['uld', 'uld', 'cerrada', "La ULD está cerrada: reábrala antes de corregirla."], ['uld', 'vuelo', 'cerrado', "El vuelo está cerrado: reábralo antes de corregir sus ULD."], ['uld', 'vuelo', 'cancelado', "El vuelo está cancelado: {$cerrado}."],
            ['uld_devolucion', 'uld_devolucion', 'anulada', "La devolución está anulada: {$cerrado}."], ['k9_factura', 'k9_factura', 'anulada', "La factura K9 está anulada: {$cerrado}."],
            ['liquidacion_aerea', 'aereo_liquidacion', 'anulada', "La liquidación está anulada: {$cerrado}."], ['liquidacion_aerea', 'aereo_liquidacion', 'cobrada', "La liquidación está cobrada: anule el cobro antes de corregirla."],
        ] as [$objetivo, $estadoDe, $codigo, $mensaje]) {
            PuntoNoRetorno::firstOrCreate(
                ['entidad_objetivo' => $objetivo, 'entidad_estado' => $estadoDe, 'estado_bloqueante_id' => Estado::idDe($estadoDe, $codigo), 'campo' => null],
                ['descripcion' => $mensaje, 'estado_id' => Estado::idDe('punto_no_retorno', 'activo')],
            );
        }
    }
}
