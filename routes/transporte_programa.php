<?php

/*
 * Rutas del PROGRAMA DE CAMIONES DEL DIA (modulo Transporte): ver, pedir, cancelar, enviar y registrar llegadas. Sin rutas de borrado.
 */

use App\Modulos\Transporte\Http\Controllers\ProgramaController;
use Illuminate\Support\Facades\Route;

Route::get('/transporte/programa', [ProgramaController::class, 'index'])->middleware('permiso:transporte.programa.ver')->name('transporte.programa.index');
Route::post('/transporte/programa/camiones', [ProgramaController::class, 'agregar'])->middleware('permiso:transporte.programa.operar')->name('transporte.programa.agregar');
Route::post('/transporte/programa/camiones/{id}/cancelar', [ProgramaController::class, 'cancelar'])->whereNumber('id')->middleware('permiso:transporte.programa.operar')->name('transporte.programa.cancelar');
Route::post('/transporte/programa/camiones/{id}/llegada', [ProgramaController::class, 'llegada'])->whereNumber('id')->middleware('permiso:transporte.programa.operar')->name('transporte.programa.llegada');
Route::post('/transporte/programa/enviar', [ProgramaController::class, 'enviar'])->middleware('permiso:transporte.programa.operar')->name('transporte.programa.enviar');
