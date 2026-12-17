<?php

/*
 * Rutas del PORTAL DE CLIENTES ("Mi carga"): el cliente crea sus bookings y carga sus guias (individual o masiva pegada).
 * Sin API ni importacion de Excel (decision del usuario). Sin rutas de borrado ni de edicion.
 */

use App\Modulos\Portal\Http\Controllers\PortalCargaController;
use Illuminate\Support\Facades\Route;

Route::get('/portal/carga', [PortalCargaController::class, 'index'])->middleware('permiso:portal.bookings.crear')->name('portal.index');
Route::post('/portal/bookings', [PortalCargaController::class, 'crearBooking'])->middleware('permiso:portal.bookings.crear')->name('portal.bookings.store');
Route::get('/portal/bookings/{id}', [PortalCargaController::class, 'booking'])->whereNumber('id')->middleware('permiso:portal.bookings.crear')->name('portal.booking');
Route::post('/portal/bookings/{id}/guias', [PortalCargaController::class, 'guia'])->whereNumber('id')->middleware('permiso:portal.guias.crear')->name('portal.guias.store');
Route::post('/portal/bookings/{id}/guias-masivo', [PortalCargaController::class, 'masivo'])->whereNumber('id')->middleware('permiso:portal.guias.masivo')->name('portal.guias.masivo');
Route::post('/portal/guias/{id}/documentos', [PortalCargaController::class, 'documento'])->whereNumber('id')->middleware('permiso:portal.documentos.subir')->name('portal.guias.documento');
