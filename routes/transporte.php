<?php

/*
 * Rutas del modulo TRANSPORTE: cola de choferes, llegadas, facturas de proveedores, tarifas y KPI. Anular = cambiar de estado con motivo; no hay rutas de borrado.
 */

use App\Modulos\Transporte\Http\Controllers\ColaController;
use App\Modulos\Transporte\Http\Controllers\FacturaController;
use App\Modulos\Transporte\Http\Controllers\KpiTransporteController;
use App\Modulos\Transporte\Http\Controllers\LlegadaController;
use App\Modulos\Transporte\Http\Controllers\TarifaController;
use Illuminate\Support\Facades\Route;

Route::get('/transporte/cola', [ColaController::class, 'index'])->middleware('permiso:transporte.cola.ver')->name('transporte.cola.index');
Route::post('/transporte/cola', [ColaController::class, 'store'])->middleware('permiso:transporte.cola.operar')->name('transporte.cola.store');
Route::post('/transporte/cola/{id}/vincular', [ColaController::class, 'vincular'])->whereNumber('id')->middleware('permiso:transporte.cola.operar')->name('transporte.cola.vincular');

Route::get('/transporte/llegadas', [LlegadaController::class, 'index'])->middleware('permiso:transporte.llegadas.ver')->name('transporte.llegadas.index');
Route::post('/transporte/llegadas', [LlegadaController::class, 'store'])->middleware('permiso:transporte.llegadas.operar')->name('transporte.llegadas.store');
Route::post('/transporte/llegadas/{id}/duplicada', [LlegadaController::class, 'duplicada'])->whereNumber('id')->middleware('permiso:transporte.llegadas.operar')->name('transporte.llegadas.duplicada');

Route::get('/transporte/facturas', [FacturaController::class, 'index'])->middleware('permiso:transporte.facturas.ver')->name('transporte.facturas.index');
Route::post('/transporte/facturas', [FacturaController::class, 'store'])->middleware('permiso:transporte.facturas.cargar')->name('transporte.facturas.store');
Route::get('/transporte/facturas/{id}', [FacturaController::class, 'show'])->whereNumber('id')->middleware('permiso:transporte.facturas.ver')->name('transporte.facturas.show');
Route::post('/transporte/facturas/{id}/{accion}', [FacturaController::class, 'estado'])->whereNumber('id')->whereIn('accion', ['sin_dudas', 'confirmar', 'anular'])->middleware('permiso:transporte.facturas.ver')->name('transporte.facturas.estado');

Route::get('/transporte/tarifas', [TarifaController::class, 'index'])->middleware('permiso:transporte.tarifas.ver')->name('transporte.tarifas.index');
Route::post('/transporte/tarifas', [TarifaController::class, 'store'])->middleware('permiso:transporte.tarifas.gestionar')->name('transporte.tarifas.store');
Route::get('/transporte/kpi', [KpiTransporteController::class, 'index'])->middleware('permiso:transporte.kpi.ver')->name('transporte.kpi.index');

// Calculadora de costo estimado (GEO por viaje, COT por semana) con la tarifa vigente
Route::get('/transporte/costos', [\App\Modulos\Transporte\Http\Controllers\CostoTransporteController::class, 'index'])->middleware('permiso:transporte.tarifas.ver')->name('transporte.costos.index');
