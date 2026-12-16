<?php

/*
 * Rutas del modulo ALMACEN: recibos de almacen (WR). Cancelar = cambiar de estado con motivo; no existen rutas de borrado.
 */

use App\Modulos\Almacen\Http\Controllers\DespachoController;
use App\Modulos\Almacen\Http\Controllers\ReciboController;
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
