<?php

/*
 * Rutas del modulo KPI Y COSTOS: tableros de solo lectura (tiempos por guia, metas por cliente y costos por dia).
 */

use App\Modulos\Kpi\Http\Controllers\KpiController;
use Illuminate\Support\Facades\Route;

Route::get('/kpi', [KpiController::class, 'index'])->middleware('permiso:kpi.tableros.ver')->name('kpi.index');
Route::get('/kpi/{tablero}', [KpiController::class, 'tablero'])->whereIn('tablero', ['tiempos', 'metas', 'costos', 'posiciones', 'skids'])->middleware('permiso:kpi.tableros.ver')->name('kpi.tablero');
