<?php

/*
 * Rutas del modulo AVIANCA / TAMPA (handling): vuelos, carga del vuelo, tarifas y liquidaciones. No hay rutas de borrado: se cancela, se
 * retira, se reemplaza o se anula siempre cambiando de estado con motivo.
 */

use App\Modulos\Avianca\Http\Controllers\CargaVueloController;
use App\Modulos\Avianca\Http\Controllers\LiquidacionController;
use App\Modulos\Avianca\Http\Controllers\TarifaController;
use App\Modulos\Avianca\Http\Controllers\VueloController;
use Illuminate\Support\Facades\Route;

Route::get('/avianca/vuelos', [VueloController::class, 'index'])->middleware('permiso:avianca.operacion.ver')->name('avianca.vuelos.index');
Route::post('/avianca/vuelos', [VueloController::class, 'store'])->middleware('permiso:avianca.operacion.operar')->name('avianca.vuelos.store');
Route::get('/avianca/vuelos/{id}', [VueloController::class, 'show'])->whereNumber('id')->middleware('permiso:avianca.operacion.ver')->name('avianca.vuelos.show');
Route::post('/avianca/vuelos/{id}/{accion}', [VueloController::class, 'cambiar'])->whereNumber('id')->whereIn('accion', ['despachar', 'cancelar', 'reabrir'])
    ->middleware('permiso:avianca.operacion.operar')->name('avianca.vuelos.cambiar');
Route::post('/avianca/vuelos/{id}/guias', [CargaVueloController::class, 'guia'])->whereNumber('id')->middleware('permiso:avianca.operacion.operar')->name('avianca.vuelos.guia');
Route::post('/avianca/vuelos/{id}/guias/{guia}/retirar', [CargaVueloController::class, 'retirarGuia'])->whereNumber(['id', 'guia'])->middleware('permiso:avianca.operacion.operar')->name('avianca.vuelos.retirar');
Route::post('/avianca/vuelos/{id}/pallets', [CargaVueloController::class, 'pallet'])->whereNumber('id')->middleware('permiso:avianca.operacion.operar')->name('avianca.vuelos.pallet');
Route::post('/avianca/vuelos/{id}/pallets/{tag}/duplicado', [CargaVueloController::class, 'duplicado'])->whereNumber(['id', 'tag'])->middleware('permiso:avianca.operacion.operar')->name('avianca.vuelos.duplicado');

Route::get('/avianca/tarifas', [TarifaController::class, 'index'])->middleware('permiso:avianca.tarifas.ver')->name('avianca.tarifas.index');
Route::post('/avianca/tarifas', [TarifaController::class, 'store'])->middleware('permiso:avianca.tarifas.gestionar')->name('avianca.tarifas.store');

Route::get('/avianca/liquidaciones', [LiquidacionController::class, 'index'])->middleware('permiso:avianca.liquidaciones.ver')->name('avianca.liquidaciones.index');
Route::post('/avianca/liquidaciones', [LiquidacionController::class, 'generar'])->middleware('permiso:avianca.liquidaciones.generar')->name('avianca.liquidaciones.generar');
Route::get('/avianca/liquidaciones/{id}', [LiquidacionController::class, 'show'])->whereNumber('id')->middleware('permiso:avianca.liquidaciones.ver')->name('avianca.liquidaciones.show');
Route::post('/avianca/liquidaciones/{id}/lineas/{linea}/excluir', [LiquidacionController::class, 'excluir'])->whereNumber(['id', 'linea'])->middleware('permiso:avianca.liquidaciones.generar')->name('avianca.liquidaciones.excluir');
Route::post('/avianca/liquidaciones/{id}/cargos', [LiquidacionController::class, 'cargo'])->whereNumber('id')->middleware('permiso:avianca.liquidaciones.generar')->name('avianca.liquidaciones.cargo');
Route::post('/avianca/liquidaciones/{id}/{accion}', [LiquidacionController::class, 'estado'])->whereNumber('id')->whereIn('accion', ['revisar', 'emitir', 'reabrir', 'anular'])
    ->middleware('permiso:avianca.liquidaciones.aprobar')->name('avianca.liquidaciones.estado');
