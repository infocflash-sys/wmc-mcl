<?php

/*
 * Rutas del modulo VENTAS: el panel general y el desglose por linea de negocio. Son de solo lectura (no hay acciones que cambien datos).
 */

use App\Modulos\Ventas\Http\Controllers\VentasController;
use Illuminate\Support\Facades\Route;

Route::get('/ventas', [VentasController::class, 'index'])->middleware('permiso:ventas.panel.ver')->name('ventas.index');
Route::get('/ventas/linea/{linea}', [VentasController::class, 'linea'])->whereIn('linea', ['aereo', 'avianca', 'almacen', 'bodega'])->middleware('permiso:ventas.panel.ver')->name('ventas.linea');
