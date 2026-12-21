<?php

use App\Modulos\Aereo\Http\Controllers\ScreeningCorreoController as C;
use Illuminate\Support\Facades\Route;

/*
| Motor de screening por AWB: bandeja de correos, carga manual y resolucion de lineas pendientes. Sin rutas de borrado.
*/
Route::get('/aereo/screening-correos', [C::class, 'index'])->middleware('permiso:aereo.screening_correos.ver')->name('aereo.screening_correos.index');
Route::get('/aereo/screening-correos/nuevo', [C::class, 'create'])->middleware('permiso:aereo.screening_correos.gestionar')->name('aereo.screening_correos.create');
Route::post('/aereo/screening-correos', [C::class, 'store'])->middleware('permiso:aereo.screening_correos.gestionar')->name('aereo.screening_correos.store');
Route::get('/aereo/screening-correos/{id}', [C::class, 'show'])->whereNumber('id')->middleware('permiso:aereo.screening_correos.ver')->name('aereo.screening_correos.show');
Route::post('/aereo/screening-correos/{id}/descartar', [C::class, 'descartarCorreo'])->whereNumber('id')->middleware('permiso:aereo.screening_correos.gestionar')->name('aereo.screening_correos.descartar_correo');
Route::post('/aereo/screening-lineas/{id}/reintentar', [C::class, 'reintentar'])->whereNumber('id')->middleware('permiso:aereo.screening_correos.gestionar')->name('aereo.screening_correos.reintentar');
Route::post('/aereo/screening-lineas/{id}/resolver', [C::class, 'resolver'])->whereNumber('id')->middleware('permiso:aereo.screening_correos.gestionar')->name('aereo.screening_correos.resolver');
Route::post('/aereo/screening-lineas/{id}/descartar', [C::class, 'descartar'])->whereNumber('id')->middleware('permiso:aereo.screening_correos.gestionar')->name('aereo.screening_correos.descartar');
