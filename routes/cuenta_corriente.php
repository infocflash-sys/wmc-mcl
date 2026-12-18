<?php

/*
 * Rutas de la CUENTA CORRIENTE de clientes: saldo de todos, libro por cliente y exportaciones (Excel/PDF). Solo lectura: sin rutas que creen o borren.
 */

use App\Modulos\CuentaCorriente\Http\Controllers\AlertaSaldoController;
use App\Modulos\CuentaCorriente\Http\Controllers\ComposicionController;
use App\Modulos\CuentaCorriente\Http\Controllers\CuentaCorrienteController;
use App\Modulos\CuentaCorriente\Http\Controllers\ReciboController;
use Illuminate\Support\Facades\Route;

Route::get('/cuenta-corriente', [CuentaCorrienteController::class, 'index'])->middleware('permiso:cuenta_corriente.ver')->name('cuenta_corriente.index');
Route::get('/cuenta-corriente/exportar/{formato}', [CuentaCorrienteController::class, 'exportarSaldos'])->whereIn('formato', ['xlsx', 'pdf'])->middleware('permiso:cuenta_corriente.exportar')->name('cuenta_corriente.exportar_saldos');
Route::get('/cuenta-corriente/{id}', [CuentaCorrienteController::class, 'show'])->whereNumber('id')->middleware('permiso:cuenta_corriente.ver')->name('cuenta_corriente.show');
Route::get('/cuenta-corriente/{id}/exportar/{formato}', [CuentaCorrienteController::class, 'exportarLibro'])->whereNumber('id')->whereIn('formato', ['xlsx', 'pdf'])->middleware('permiso:cuenta_corriente.exportar')->name('cuenta_corriente.exportar_libro');

// Cobranza: emitir un recibo (medios de pago + imputacion a facturas), ver su ficha y anularlo con motivo (no se borra).
Route::get('/cuenta-corriente/{id}/recibo/nuevo', [ReciboController::class, 'create'])->whereNumber('id')->middleware('permiso:cuenta_corriente.recibos.emitir')->name('cuenta_corriente.recibos.create');
Route::post('/cuenta-corriente/{id}/recibo', [ReciboController::class, 'store'])->whereNumber('id')->middleware('permiso:cuenta_corriente.recibos.emitir')->name('cuenta_corriente.recibos.store');
Route::get('/cuenta-corriente/recibos/{rid}', [ReciboController::class, 'show'])->whereNumber('rid')->middleware('permiso:cuenta_corriente.ver')->name('cuenta_corriente.recibos.show');
Route::post('/cuenta-corriente/recibos/{rid}/anular', [ReciboController::class, 'anular'])->whereNumber('rid')->middleware('permiso:cuenta_corriente.recibos.anular')->name('cuenta_corriente.recibos.anular');

// Alertas programadas de saldo por mail: reglas, destinatarios, frecuencia, "enviar ahora" y bitacora (nada se borra: se pausa).
Route::get('/cuenta-corriente/alertas', [AlertaSaldoController::class, 'index'])->middleware('permiso:cuenta_corriente.alertas.ver')->name('alertas_saldo.index');
Route::get('/cuenta-corriente/alertas/nueva', [AlertaSaldoController::class, 'create'])->middleware('permiso:cuenta_corriente.alertas.gestionar')->name('alertas_saldo.create');
Route::post('/cuenta-corriente/alertas', [AlertaSaldoController::class, 'store'])->middleware('permiso:cuenta_corriente.alertas.gestionar')->name('alertas_saldo.store');
Route::get('/cuenta-corriente/alertas/{id}/editar', [AlertaSaldoController::class, 'edit'])->whereNumber('id')->middleware('permiso:cuenta_corriente.alertas.gestionar')->name('alertas_saldo.edit');
Route::post('/cuenta-corriente/alertas/{id}', [AlertaSaldoController::class, 'update'])->whereNumber('id')->middleware('permiso:cuenta_corriente.alertas.gestionar')->name('alertas_saldo.update');
Route::post('/cuenta-corriente/alertas/{id}/estado', [AlertaSaldoController::class, 'estado'])->whereNumber('id')->middleware('permiso:cuenta_corriente.alertas.gestionar')->name('alertas_saldo.estado');
Route::post('/cuenta-corriente/alertas/{id}/enviar', [AlertaSaldoController::class, 'enviar'])->whereNumber('id')->middleware('permiso:cuenta_corriente.alertas.gestionar')->name('alertas_saldo.enviar');
Route::get('/cuenta-corriente/alertas/{id}/envios', [AlertaSaldoController::class, 'envios'])->whereNumber('id')->middleware('permiso:cuenta_corriente.alertas.ver')->name('alertas_saldo.envios');

// Composicion del saldo: que facturas y pagos a cuenta forman lo que el cliente debe hoy (lo cancelado al 100 % no aparece).
Route::get('/cuenta-corriente/{id}/composicion', [ComposicionController::class, 'show'])->whereNumber('id')->middleware('permiso:cuenta_corriente.ver')->name('cuenta_corriente.composicion');
Route::get('/cuenta-corriente/{id}/composicion/exportar/{formato}', [ComposicionController::class, 'exportar'])->whereNumber('id')->whereIn('formato', ['xlsx', 'pdf'])->middleware('permiso:cuenta_corriente.exportar')->name('cuenta_corriente.composicion_exportar');
