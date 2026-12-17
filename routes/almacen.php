<?php

/*
 * Rutas del modulo ALMACEN: recibos de almacen (WR). Cancelar = cambiar de estado con motivo; no existen rutas de borrado.
 */

use App\Modulos\Almacen\Http\Controllers\AlertaController;
use App\Modulos\Almacen\Http\Controllers\CargoAlmacenController;
use App\Modulos\Almacen\Http\Controllers\LiquidacionAlmacenController;
use App\Modulos\Almacen\Http\Controllers\TarifarioController;
use App\Modulos\Almacen\Http\Controllers\DespachoController;
use App\Modulos\Almacen\Http\Controllers\DocumentoController;
use App\Modulos\Almacen\Http\Controllers\ReciboController;
use App\Modulos\Almacen\Http\Controllers\ServicioController;
use Illuminate\Support\Facades\Route;

Route::get('/almacen/recibos', [ReciboController::class, 'index'])->middleware('permiso:almacen.recibos.ver')->name('almacen.recibos.index');
Route::post('/almacen/recibos', [ReciboController::class, 'store'])->middleware('permiso:almacen.recibos.crear')->name('almacen.recibos.store');
Route::get('/almacen/recibos/{id}', [ReciboController::class, 'show'])->whereNumber('id')->middleware('permiso:almacen.recibos.ver')->name('almacen.recibos.show');
Route::post('/almacen/recibos/{id}/linea', [ReciboController::class, 'agregarLinea'])->whereNumber('id')->middleware('permiso:almacen.recibos.crear')->name('almacen.recibos.linea');
Route::post('/almacen/recibos/{id}/cancelar', [ReciboController::class, 'cancelar'])->whereNumber('id')->middleware('permiso:almacen.recibos.cancelar')->name('almacen.recibos.cancelar');

// Despachos en contenedor: reserva con recibos, salida (gate out) y cancelacion con motivo (sin borrado).
Route::get('/almacen/despachos', [DespachoController::class, 'index'])->middleware('permiso:almacen.despachos.ver')->name('almacen.despachos.index');
Route::post('/almacen/despachos', [DespachoController::class, 'store'])->middleware('permiso:almacen.despachos.crear')->name('almacen.despachos.store');
Route::get('/almacen/despachos/{id}', [DespachoController::class, 'show'])->whereNumber('id')->middleware('permiso:almacen.despachos.ver')->name('almacen.despachos.show');
Route::post('/almacen/despachos/{id}/salida', [DespachoController::class, 'salida'])->whereNumber('id')->middleware('permiso:almacen.despachos.operar')->name('almacen.despachos.salida');
Route::post('/almacen/despachos/{id}/cancelar', [DespachoController::class, 'cancelar'])->whereNumber('id')->middleware('permiso:almacen.despachos.operar')->name('almacen.despachos.cancelar');

// Checklist documental: controles por tipo de documento, archivos, comentarios y archivado (todo con estado, sin borrado).
Route::get('/almacen/documentos', [DocumentoController::class, 'index'])->middleware('permiso:almacen.documentos.ver')->name('almacen.documentos.index');
Route::post('/almacen/documentos', [DocumentoController::class, 'store'])->middleware('permiso:almacen.documentos.operar')->name('almacen.documentos.store');
Route::get('/almacen/documentos/{id}', [DocumentoController::class, 'show'])->whereNumber('id')->middleware('permiso:almacen.documentos.ver')->name('almacen.documentos.show');
Route::post('/almacen/documentos/{id}/controles/{control}', [DocumentoController::class, 'marcar'])->whereNumber(['id', 'control'])->middleware('permiso:almacen.documentos.operar')->name('almacen.documentos.marcar');
Route::post('/almacen/documentos/{id}/archivos', [DocumentoController::class, 'adjuntar'])->whereNumber('id')->middleware('permiso:almacen.documentos.operar')->name('almacen.documentos.adjuntar');
Route::post('/almacen/documentos/{id}/comentarios', [DocumentoController::class, 'comentar'])->whereNumber('id')->middleware('permiso:almacen.documentos.operar')->name('almacen.documentos.comentar');
Route::post('/almacen/documentos/{id}/quitar/{tipo}/{item}', [DocumentoController::class, 'quitar'])->whereNumber(['id', 'item'])->middleware('permiso:almacen.documentos.archivar')->name('almacen.documentos.quitar');
Route::post('/almacen/documentos/{id}/archivar', [DocumentoController::class, 'archivar'])->whereNumber('id')->middleware('permiso:almacen.documentos.archivar')->name('almacen.documentos.archivar');

// Alertas de almacenaje: registro de avisos por recibo, reglas (se pueden cambiar con permiso propio) y corridas.
Route::get('/almacen/alertas', [AlertaController::class, 'index'])->middleware('permiso:almacen.alertas.ver')->name('almacen.alertas.index');
Route::post('/almacen/alertas/reglas/{id}', [AlertaController::class, 'regla'])->whereNumber('id')->middleware('permiso:almacen.alertas.configurar')->name('almacen.alertas.regla');

// Servicios de bodega: ordenes de servicio (SO), sus servicios, inspecciones y ordenes de entrega (DO); anular = estado con motivo.
Route::get('/almacen/servicios', [ServicioController::class, 'index'])->middleware('permiso:almacen.servicios.ver')->name('almacen.servicios.index');
Route::post('/almacen/servicios', [ServicioController::class, 'store'])->middleware('permiso:almacen.servicios.crear')->name('almacen.servicios.store');
Route::get('/almacen/servicios/{id}', [ServicioController::class, 'show'])->whereNumber('id')->middleware('permiso:almacen.servicios.ver')->name('almacen.servicios.show');
Route::post('/almacen/servicios/{id}/avanzar', [ServicioController::class, 'avanzar'])->whereNumber('id')->middleware('permiso:almacen.servicios.operar')->name('almacen.servicios.avanzar');
Route::post('/almacen/servicios/{id}/anular', [ServicioController::class, 'anular'])->whereNumber('id')->middleware('permiso:almacen.servicios.anular')->name('almacen.servicios.anular');
Route::post('/almacen/servicios/{id}/items', [ServicioController::class, 'item'])->whereNumber('id')->middleware('permiso:almacen.servicios.crear')->name('almacen.servicios.item');
Route::post('/almacen/servicios/{id}/items/{itemId}', [ServicioController::class, 'itemEstado'])->whereNumber(['id', 'itemId'])->middleware('permiso:almacen.servicios.operar')->name('almacen.servicios.item_estado');
Route::post('/almacen/servicios/{id}/inspecciones', [ServicioController::class, 'inspeccion'])->whereNumber('id')->middleware('permiso:almacen.servicios.operar')->name('almacen.servicios.inspeccion');
Route::post('/almacen/servicios/{id}/entregas', [ServicioController::class, 'entrega'])->whereNumber('id')->middleware('permiso:almacen.servicios.operar')->name('almacen.servicios.entrega');
Route::post('/almacen/servicios/{id}/entregas/{entregaId}/entregada', [ServicioController::class, 'entregada'])->whereNumber(['id', 'entregaId'])->middleware('permiso:almacen.servicios.operar')->name('almacen.servicios.entregada');

// Tarifario, cargos y liquidaciones de almacen y de servicios de bodega (sin borrado: se anula con motivo).
Route::get('/almacen/tarifas', [TarifarioController::class, 'index'])->middleware('permiso:almacen.tarifas.ver')->name('almacen.tarifas.index');
Route::post('/almacen/tarifas/{circuito}/excepcion', [TarifarioController::class, 'excepcion'])->whereIn('circuito', ['almacen', 'bodega'])->middleware('permiso:almacen.tarifas.gestionar')->name('almacen.tarifas.excepcion');
Route::post('/almacen/tarifas/{circuito}/{id}', [TarifarioController::class, 'precio'])->whereIn('circuito', ['almacen', 'bodega'])->whereNumber('id')->middleware('permiso:almacen.tarifas.gestionar')->name('almacen.tarifas.precio');
Route::get('/almacen/cargos', [CargoAlmacenController::class, 'index'])->middleware('permiso:almacen.cargos.ver')->name('almacen.cargos.index');
Route::post('/almacen/cargos/generar/{tipo}/{id}', [CargoAlmacenController::class, 'generar'])->whereIn('tipo', ['recibo', 'despacho'])->whereNumber('id')->middleware('permiso:almacen.cargos.crear')->name('almacen.cargos.generar');
Route::post('/almacen/cargos', [CargoAlmacenController::class, 'agregar'])->middleware('permiso:almacen.cargos.crear')->name('almacen.cargos.agregar');
Route::post('/almacen/cargos/{circuito}/{id}/anular', [CargoAlmacenController::class, 'anular'])->whereIn('circuito', ['almacen', 'bodega'])->whereNumber('id')->middleware('permiso:almacen.cargos.anular')->name('almacen.cargos.anular');
Route::get('/almacen/liquidaciones', [LiquidacionAlmacenController::class, 'index'])->middleware('permiso:almacen.liquidaciones.ver')->name('almacen.liquidaciones.index');
Route::post('/almacen/liquidaciones', [LiquidacionAlmacenController::class, 'generar'])->middleware('permiso:almacen.liquidaciones.generar')->name('almacen.liquidaciones.generar');
Route::get('/almacen/liquidaciones/{circuito}/{id}', [LiquidacionAlmacenController::class, 'show'])->whereIn('circuito', ['almacen', 'bodega'])->whereNumber('id')->middleware('permiso:almacen.liquidaciones.ver')->name('almacen.liquidaciones.show');
Route::post('/almacen/liquidaciones/{circuito}/{id}/{accion}', [LiquidacionAlmacenController::class, 'estado'])->whereIn('circuito', ['almacen', 'bodega'])->whereNumber('id')->whereIn('accion', ['emitir', 'cobrar', 'anular'])
    ->middleware('permiso:almacen.liquidaciones.aprobar')->name('almacen.liquidaciones.estado');
