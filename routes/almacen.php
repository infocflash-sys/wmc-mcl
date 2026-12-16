<?php

/*
 * Rutas del modulo ALMACEN: recibos de almacen (WR). Cancelar = cambiar de estado con motivo; no existen rutas de borrado.
 */

use App\Modulos\Almacen\Http\Controllers\ReciboController;
use Illuminate\Support\Facades\Route;

Route::get('/almacen/recibos', [ReciboController::class, 'index'])->middleware('permiso:almacen.recibos.ver')->name('almacen.recibos.index');
Route::post('/almacen/recibos', [ReciboController::class, 'store'])->middleware('permiso:almacen.recibos.crear')->name('almacen.recibos.store');
Route::get('/almacen/recibos/{id}', [ReciboController::class, 'show'])->whereNumber('id')->middleware('permiso:almacen.recibos.ver')->name('almacen.recibos.show');
Route::post('/almacen/recibos/{id}/linea', [ReciboController::class, 'agregarLinea'])->whereNumber('id')->middleware('permiso:almacen.recibos.crear')->name('almacen.recibos.linea');
Route::post('/almacen/recibos/{id}/cancelar', [ReciboController::class, 'cancelar'])->whereNumber('id')->middleware('permiso:almacen.recibos.cancelar')->name('almacen.recibos.cancelar');
