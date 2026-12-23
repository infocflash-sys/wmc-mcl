<?php

/*
 * Rutas del modulo VENTAS: un unico panel de solo lectura con lo facturado por la compania (no hay acciones que cambien datos).
 */

use App\Modulos\Ventas\Http\Controllers\VentasController;
use Illuminate\Support\Facades\Route;

Route::get('/ventas', [VentasController::class, 'index'])->middleware('permiso:ventas.panel.ver')->name('ventas.index');
