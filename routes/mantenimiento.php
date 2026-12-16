<?php

/*
 * Rutas del modulo MANTENIMIENTO: solo la pantalla de entrada (buscador, matriz de edicion y libro). Las correcciones en si
 * van por la ruta generica /correcciones/{entidad}/{id} (permisos propios de cada entidad). Sin rutas de borrado.
 */

use App\Modulos\Mantenimiento\Http\Controllers\MantenimientoController;
use Illuminate\Support\Facades\Route;

Route::get('/mantenimiento', [MantenimientoController::class, 'index'])->middleware('permiso:mantenimiento.ver')->name('mantenimiento.index');
