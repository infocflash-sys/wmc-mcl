<?php

use App\Modulos\Administracion\Http\Controllers\AuditoriaRegistroController;
use App\Modulos\Administracion\Http\Controllers\CuentaController;
use App\Modulos\Administracion\Http\Controllers\SegundoFactorCuentaController;
use App\Nucleo\Http\CorreccionController;
use App\Nucleo\Http\PanelController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| NUCLEO: panel, cuenta propia, correccion controlada y ficha de auditoria por registro
|--------------------------------------------------------------------------
| Se incluye desde web.php dentro de la zona autenticada. Son piezas transversales a todos los modulos.
*/

// Panel de inicio (los datos ya vienen filtrados por cliente si el usuario es externo)
Route::get('/', PanelController::class)->name('panel');

// Emergente de pendientes de produccion: Aceptar lo oculta en esta sesion
Route::post('/pendientes/aceptar', [\App\Nucleo\Http\PendientesController::class, 'aceptar'])->name('pendientes.aceptar');

// Cuenta propia: cada usuario cambia su clave, sin permiso especial
Route::get('/cuenta/clave', [CuentaController::class, 'formularioClave'])->name('cuenta.clave');
Route::post('/cuenta/clave', [CuentaController::class, 'guardarClave'])->name('cuenta.clave.guardar');

// Segundo factor (TOTP) propio: alta con QR, codigos de respaldo y baja (si el rol no lo exige)
Route::get('/cuenta/segundo-factor', [SegundoFactorCuentaController::class, 'mostrar'])->name('cuenta.segundo_factor');
Route::post('/cuenta/segundo-factor/activar', [SegundoFactorCuentaController::class, 'activar'])->name('cuenta.segundo_factor.activar');
Route::post('/cuenta/segundo-factor/respaldo', [SegundoFactorCuentaController::class, 'regenerar'])->name('cuenta.segundo_factor.regenerar');
Route::post('/cuenta/segundo-factor/desactivar', [SegundoFactorCuentaController::class, 'desactivar'])->name('cuenta.segundo_factor.desactivar');

// Ficha de auditoria de UN registro (antes/despues campo por campo) y reversion segura de correcciones
Route::get('/auditoria/{tabla}/{id}', [AuditoriaRegistroController::class, 'show'])->where('tabla', '[a-z_]+')->whereNumber('id')
    ->middleware('permiso:administracion.auditoria.ver')->name('auditoria.registro');
// OJO con el orden: esta ruta debe ir ANTES de la generica /correcciones/{entidad}/{id}, que la taparia.
Route::post('/correcciones/revertir/{correccion}', [AuditoriaRegistroController::class, 'revertir'])->whereNumber('correccion')->name('correcciones.revertir');

// Correccion controlada: generica para cualquier entidad registrada en config/correcciones.php (el permiso lo declara cada entidad)
Route::get('/correcciones/{entidad}/{id}', [CorreccionController::class, 'show'])->where('entidad', '[a-z_]+')->whereNumber('id')->name('correcciones.show');
Route::post('/correcciones/{entidad}/{id}', [CorreccionController::class, 'aplicar'])->where('entidad', '[a-z_]+')->whereNumber('id')->name('correcciones.aplicar');
Route::post('/correcciones/{entidad}/{id}/estado', [CorreccionController::class, 'forzarEstado'])->where('entidad', '[a-z_]+')->whereNumber('id')->name('correcciones.estado');
Route::post('/correcciones/{entidad}/{id}/documento', [CorreccionController::class, 'documento'])->where('entidad', '[a-z_]+')->whereNumber('id')->name('correcciones.documento');

// Descarga de documentos con versiones (el permiso se valida segun el dueno del documento).
Route::get('/documentos/{id}/descargar', [\App\Nucleo\Http\DocumentoController::class, 'descargar'])->whereNumber('id')->name('documentos.descargar');
