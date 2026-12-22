<?php

/*
 * Rutas de las LIQUIDACIONES AEREAS: lista, armado, ficha, acciones y tablero de pendientes. Anular = cambiar de estado con motivo; no hay rutas de borrado.
 */

use App\Modulos\Aereo\Http\Controllers\CruceGuiasCargosController;
use App\Modulos\Aereo\Http\Controllers\LiquidacionAereaController;
use App\Modulos\Aereo\Http\Controllers\PendientesLiquidarController;
use Illuminate\Support\Facades\Route;

Route::get('/aereo/liquidaciones', [LiquidacionAereaController::class, 'index'])->middleware('permiso:aereo.liquidaciones.ver')->name('aereo.liquidaciones.index');
Route::post('/aereo/liquidaciones', [LiquidacionAereaController::class, 'generar'])->middleware('permiso:aereo.liquidaciones.generar')->name('aereo.liquidaciones.generar');
Route::get('/aereo/liquidaciones/pendientes', [PendientesLiquidarController::class, 'index'])->middleware('permiso:aereo.liquidaciones.ver')->name('aereo.liquidaciones.pendientes');
Route::get('/aereo/liquidaciones/{id}', [LiquidacionAereaController::class, 'show'])->whereNumber('id')->middleware('permiso:aereo.liquidaciones.ver')->name('aereo.liquidaciones.show');
Route::post('/aereo/liquidaciones/{id}/{accion}', [LiquidacionAereaController::class, 'accion'])->whereNumber('id')->whereIn('accion', ['emitir', 'anular', 'cobrar', 'nota'])->middleware('permiso:aereo.liquidaciones.ver')->name('aereo.liquidaciones.accion');
Route::post('/aereo/cobros/{id}/anular', [LiquidacionAereaController::class, 'anularCobro'])->whereNumber('id')->middleware('permiso:aereo.liquidaciones.cobrar')->name('aereo.cobros.anular');
// Cruce guias <-> cargos (chequeo que en la referencia hace el agente nocturno `crossCheck`): reporte de solo lectura.
Route::get('/aereo/liquidaciones/cruce', [CruceGuiasCargosController::class, 'index'])->middleware('permiso:aereo.liquidaciones.ver')->name('aereo.liquidaciones.cruce');
