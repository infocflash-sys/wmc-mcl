<?php

/*
 * Rutas de la CUENTA CORRIENTE de clientes: saldo de todos, libro por cliente y exportaciones (Excel/PDF). Solo lectura: sin rutas que creen o borren.
 */

use App\Modulos\CuentaCorriente\Http\Controllers\CuentaCorrienteController;
use Illuminate\Support\Facades\Route;

Route::get('/cuenta-corriente', [CuentaCorrienteController::class, 'index'])->middleware('permiso:cuenta_corriente.ver')->name('cuenta_corriente.index');
Route::get('/cuenta-corriente/exportar/{formato}', [CuentaCorrienteController::class, 'exportarSaldos'])->whereIn('formato', ['xlsx', 'pdf'])->middleware('permiso:cuenta_corriente.exportar')->name('cuenta_corriente.exportar_saldos');
Route::get('/cuenta-corriente/{id}', [CuentaCorrienteController::class, 'show'])->whereNumber('id')->middleware('permiso:cuenta_corriente.ver')->name('cuenta_corriente.show');
Route::get('/cuenta-corriente/{id}/exportar/{formato}', [CuentaCorrienteController::class, 'exportarLibro'])->whereNumber('id')->whereIn('formato', ['xlsx', 'pdf'])->middleware('permiso:cuenta_corriente.exportar')->name('cuenta_corriente.exportar_libro');
