<?php

/*
 * Rutas de manifiestos de bolsas y splits (control por escaneo) del modulo aereo. Sin rutas de borrado.
 */

use App\Modulos\Aereo\Http\Controllers\CargoController;
use App\Modulos\Aereo\Http\Controllers\CargoAjustesController;
use App\Modulos\Aereo\Http\Controllers\ManifiestoController;
use App\Modulos\Aereo\Http\Controllers\PedidoRetiroController;
use App\Modulos\Aereo\Http\Controllers\ScreeningController;
use App\Modulos\Aereo\Http\Controllers\TarifarioController;
use App\Modulos\Aereo\Http\Controllers\SplitController;
use App\Modulos\Aereo\Http\Controllers\UldController;
use App\Modulos\Aereo\Http\Controllers\UldDevolucionController;
use App\Modulos\Aereo\Http\Controllers\K9Controller;
use App\Modulos\Aereo\Http\Controllers\OrdenEntregaController;
use Illuminate\Support\Facades\Route;

// Manifiestos de bolsas (subida de Excel como version nueva) y splits (control de bolsas por escaneo). Sin rutas de borrado.
Route::get('/aereo/manifiestos', [ManifiestoController::class, 'index'])->middleware('permiso:aereo.manifiestos.ver')->name('aereo.manifiestos.index');
Route::get('/aereo/manifiestos/nuevo', [ManifiestoController::class, 'create'])->middleware('permiso:aereo.manifiestos.crear')->name('aereo.manifiestos.create');
Route::post('/aereo/manifiestos', [ManifiestoController::class, 'store'])->middleware('permiso:aereo.manifiestos.crear')->name('aereo.manifiestos.store');
Route::get('/aereo/manifiestos/{id}', [ManifiestoController::class, 'show'])->whereNumber('id')->middleware('permiso:aereo.manifiestos.ver')->name('aereo.manifiestos.show');

Route::get('/aereo/splits', [SplitController::class, 'index'])->middleware('permiso:aereo.splits.ver')->name('aereo.splits.index');
Route::post('/aereo/splits', [SplitController::class, 'store'])->middleware('permiso:aereo.splits.crear')->name('aereo.splits.store');
Route::get('/aereo/splits/{id}', [SplitController::class, 'show'])->whereNumber('id')->middleware('permiso:aereo.splits.ver')->name('aereo.splits.show');
Route::get('/aereo/splits/{id}/informe', [SplitController::class, 'informe'])->whereNumber('id')->middleware('permiso:aereo.splits.ver')->name('aereo.splits.informe');
Route::post('/aereo/splits/{id}/escanear', [SplitController::class, 'escanear'])->whereNumber('id')->middleware('permiso:aereo.splits.modificar')->name('aereo.splits.escanear');
Route::post('/aereo/splits/{id}/retirar', [SplitController::class, 'retirar'])->whereNumber('id')->middleware('permiso:aereo.splits.modificar')->name('aereo.splits.retirar');
Route::post('/aereo/splits/{id}/accion', [SplitController::class, 'accion'])->whereNumber('id')->name('aereo.splits.accion');

// Pedidos de retiro del cliente dentro del booking (alta, edicion mientras esta solicitado, documentos, proceso y acciones).
Route::get('/aereo/pedidos-retiro', [PedidoRetiroController::class, 'index'])->middleware('permiso:aereo.pedidos_retiro.ver')->name('aereo.pedidos_retiro.index');
Route::get('/aereo/pedidos-retiro/nuevo', [PedidoRetiroController::class, 'create'])->middleware('permiso:aereo.pedidos_retiro.crear')->name('aereo.pedidos_retiro.create');
Route::post('/aereo/pedidos-retiro', [PedidoRetiroController::class, 'store'])->middleware('permiso:aereo.pedidos_retiro.crear')->name('aereo.pedidos_retiro.store');
Route::get('/aereo/pedidos-retiro/{id}', [PedidoRetiroController::class, 'show'])->whereNumber('id')->middleware('permiso:aereo.pedidos_retiro.ver')->name('aereo.pedidos_retiro.show');
Route::get('/aereo/pedidos-retiro/{id}/editar', [PedidoRetiroController::class, 'edit'])->whereNumber('id')->middleware('permiso:aereo.pedidos_retiro.modificar')->name('aereo.pedidos_retiro.edit');
Route::put('/aereo/pedidos-retiro/{id}', [PedidoRetiroController::class, 'update'])->whereNumber('id')->middleware('permiso:aereo.pedidos_retiro.modificar')->name('aereo.pedidos_retiro.update');
Route::post('/aereo/pedidos-retiro/{id}/documento', [PedidoRetiroController::class, 'subirDocumento'])->whereNumber('id')->middleware('permiso:aereo.pedidos_retiro.modificar')->name('aereo.pedidos_retiro.documento');
Route::post('/aereo/pedidos-retiro/{id}/procesar', [PedidoRetiroController::class, 'procesar'])->whereNumber('id')->middleware('permiso:aereo.pedidos_retiro.cambiar_estado')->name('aereo.pedidos_retiro.procesar');
Route::post('/aereo/pedidos-retiro/{id}/accion', [PedidoRetiroController::class, 'accion'])->whereNumber('id')->name('aereo.pedidos_retiro.accion');

// Screening del booking (un registro por booking): ficha, guardado, certificado con versiones y acciones de estado.
Route::get('/aereo/bookings/{id}/screening', [ScreeningController::class, 'show'])->whereNumber('id')->middleware('permiso:aereo.screenings.ver')->name('aereo.screenings.show');
Route::post('/aereo/bookings/{id}/screening', [ScreeningController::class, 'guardar'])->whereNumber('id')->middleware('permiso:aereo.screenings.modificar')->name('aereo.screenings.guardar');
Route::post('/aereo/bookings/{id}/screening/certificado', [ScreeningController::class, 'certificado'])->whereNumber('id')->middleware('permiso:aereo.screenings.modificar')->name('aereo.screenings.certificado');
Route::post('/aereo/screenings/{id}/accion', [ScreeningController::class, 'accion'])->whereNumber('id')->name('aereo.screenings.accion');

// Tarifario: catalogo de conceptos, tarifas por cliente con vigencia y datos de facturacion. Sin borrado: las tarifas se reemplazan.
Route::get('/aereo/tarifario', [TarifarioController::class, 'index'])->middleware('permiso:aereo.tarifario.ver')->name('aereo.tarifario.index');
Route::post('/aereo/tarifario/conceptos', [TarifarioController::class, 'crearConcepto'])->middleware('permiso:aereo.tarifario.modificar')->name('aereo.tarifario.concepto');
Route::get('/aereo/tarifario/clientes/{id}', [TarifarioController::class, 'cliente'])->whereNumber('id')->middleware('permiso:aereo.tarifario.ver')->name('aereo.tarifario.cliente');
Route::post('/aereo/tarifario/clientes/{id}/tarifa', [TarifarioController::class, 'cambiar'])->whereNumber('id')->middleware('permiso:aereo.tarifario.modificar')->name('aereo.tarifario.cambiar');
Route::post('/aereo/tarifario/clientes/{id}/facturacion', [TarifarioController::class, 'facturacion'])->whereNumber('id')->middleware('permiso:aereo.tarifario.modificar')->name('aereo.tarifario.facturacion');

// Cargos (liquidacion previa): listado y descarte con motivo; los cargos nacen al despachar la guia. Sin borrado.
Route::get('/aereo/cargos', [CargoController::class, 'index'])->middleware('permiso:aereo.cargos.ver')->name('aereo.cargos.index');
Route::post('/aereo/cargos/{id}/descartar', [CargoController::class, 'descartar'])->whereNumber('id')->middleware('permiso:aereo.cargos.descartar')->name('aereo.cargos.descartar');

// Armado de ULD: lista, alta, ficha, carga y quita de guias, cerrar/reabrir. Quitar = pasar a inactiva (sin borrado).
Route::get('/aereo/ulds', [UldController::class, 'index'])->middleware('permiso:aereo.ulds.ver')->name('aereo.ulds.index');
Route::post('/aereo/ulds', [UldController::class, 'store'])->middleware('permiso:aereo.ulds.modificar')->name('aereo.ulds.store');
Route::get('/aereo/ulds/{id}', [UldController::class, 'show'])->whereNumber('id')->middleware('permiso:aereo.ulds.ver')->name('aereo.ulds.show');
Route::post('/aereo/ulds/{id}/cargar', [UldController::class, 'cargar'])->whereNumber('id')->middleware('permiso:aereo.ulds.modificar')->name('aereo.ulds.cargar');
Route::post('/aereo/ulds/{id}/quitar/{cargaId}', [UldController::class, 'quitar'])->whereNumber(['id', 'cargaId'])->middleware('permiso:aereo.ulds.modificar')->name('aereo.ulds.quitar');
Route::post('/aereo/ulds/{id}/{accion}', [UldController::class, 'accion'])->whereNumber('id')->middleware('permiso:aereo.ulds.modificar')->name('aereo.ulds.accion');

// Ordenes de entrega (DO) y seguimiento del camion por hitos. Quitar guias/ULD = pasar a inactiva con motivo (sin borrado).
Route::get('/aereo/ordenes-entrega', [OrdenEntregaController::class, 'index'])->middleware('permiso:aereo.ordenes_entrega.ver')->name('aereo.ordenes_entrega.index');
Route::post('/aereo/ordenes-entrega', [OrdenEntregaController::class, 'store'])->middleware('permiso:aereo.ordenes_entrega.modificar')->name('aereo.ordenes_entrega.store');
Route::get('/aereo/ordenes-entrega/{id}', [OrdenEntregaController::class, 'show'])->whereNumber('id')->middleware('permiso:aereo.ordenes_entrega.ver')->name('aereo.ordenes_entrega.show');
Route::post('/aereo/ordenes-entrega/{id}/guia', [OrdenEntregaController::class, 'agregarGuia'])->whereNumber('id')->middleware('permiso:aereo.ordenes_entrega.modificar')->name('aereo.ordenes_entrega.guia');
Route::post('/aereo/ordenes-entrega/{id}/uld', [OrdenEntregaController::class, 'agregarUld'])->whereNumber('id')->middleware('permiso:aereo.ordenes_entrega.modificar')->name('aereo.ordenes_entrega.uld');
Route::post('/aereo/ordenes-entrega/{id}/quitar/{tipo}/{itemId}', [OrdenEntregaController::class, 'quitar'])->whereNumber(['id', 'itemId'])->middleware('permiso:aereo.ordenes_entrega.modificar')->name('aereo.ordenes_entrega.quitar');
Route::post('/aereo/ordenes-entrega/{id}/despachar', [OrdenEntregaController::class, 'despachar'])->whereNumber('id')->middleware('permiso:aereo.ordenes_entrega.modificar')->name('aereo.ordenes_entrega.despachar');
Route::post('/aereo/ordenes-entrega/{id}/hito/{hito}', [OrdenEntregaController::class, 'hito'])->whereNumber('id')->middleware('permiso:aereo.ordenes_entrega.modificar')->name('aereo.ordenes_entrega.hito');

// Servicio K9: plan diario (franjas por dia) y facturas del proveedor (solo lectura). Quitar franja = pasar a inactiva con motivo.
Route::get('/aereo/k9', [K9Controller::class, 'index'])->middleware('permiso:aereo.k9.ver')->name('aereo.k9.index');
Route::post('/aereo/k9/bloques', [K9Controller::class, 'agregarBloque'])->middleware('permiso:aereo.k9.modificar')->name('aereo.k9.bloque');
Route::post('/aereo/k9/bloques/{id}/quitar', [K9Controller::class, 'quitarBloque'])->whereNumber('id')->middleware('permiso:aereo.k9.modificar')->name('aereo.k9.quitar');
Route::get('/aereo/k9/facturas', [K9Controller::class, 'facturas'])->middleware('permiso:aereo.k9.ver')->name('aereo.k9.facturas');
Route::get('/aereo/k9/facturas/{id}', [K9Controller::class, 'factura'])->whereNumber('id')->middleware('permiso:aereo.k9.ver')->name('aereo.k9.factura');

// Devoluciones de ULD a la aerolinea: lista, alta, ficha y anulacion con motivo (sin borrado).
Route::get('/aereo/uld-devoluciones', [UldDevolucionController::class, 'index'])->middleware('permiso:aereo.uld_devoluciones.ver')->name('aereo.uld_devoluciones.index');
Route::post('/aereo/uld-devoluciones', [UldDevolucionController::class, 'store'])->middleware('permiso:aereo.uld_devoluciones.modificar')->name('aereo.uld_devoluciones.store');
Route::get('/aereo/uld-devoluciones/{id}', [UldDevolucionController::class, 'show'])->whereNumber('id')->middleware('permiso:aereo.uld_devoluciones.ver')->name('aereo.uld_devoluciones.show');
Route::post('/aereo/uld-devoluciones/{id}/anular', [UldDevolucionController::class, 'anular'])->whereNumber('id')->middleware('permiso:aereo.uld_devoluciones.modificar')->name('aereo.uld_devoluciones.anular');

// Ajustes de cargos como en la produccion de MCL: tarifa manual, exoneracion de minimo, cargo manual y recuperacion de faltantes.
Route::post('/aereo/cargos/{id}/ajustar', [CargoAjustesController::class, 'ajustar'])->whereNumber('id')->middleware('permiso:aereo.cargos.ajustar')->name('aereo.cargos.ajustar');
Route::post('/aereo/cargos/{id}/exonerar', [CargoAjustesController::class, 'exonerar'])->whereNumber('id')->middleware('permiso:aereo.cargos.ajustar')->name('aereo.cargos.exonerar');
Route::post('/aereo/cargos/manual', [CargoAjustesController::class, 'manual'])->middleware('permiso:aereo.cargos.crear_manual')->name('aereo.cargos.manual');
Route::post('/aereo/cargos/recuperar', [CargoAjustesController::class, 'recuperar'])->middleware('permiso:aereo.cargos.recuperar')->name('aereo.cargos.recuperar');
