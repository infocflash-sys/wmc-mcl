<?php

/*
 * Ruta del TABLERO DE BODEGA AEREO: estado de cada guia, solo lectura (usa el permiso de ver guias).
 */

use App\Modulos\Aereo\Http\Controllers\TableroBodegaController;
use Illuminate\Support\Facades\Route;

Route::get('/aereo/tablero-bodega', [TableroBodegaController::class, 'index'])->middleware('permiso:aereo.guias.ver')->name('aereo.tablero.index');
