<?php

/*
 * Rutas de manifiestos de bolsas y splits (control por escaneo) del modulo aereo. Sin rutas de borrado.
 */

use App\Modulos\Aereo\Http\Controllers\ManifiestoController;
use App\Modulos\Aereo\Http\Controllers\SplitController;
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
