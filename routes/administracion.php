<?php

use App\Modulos\Administracion\Http\Controllers\AuditoriaController;
use App\Modulos\Administracion\Http\Controllers\EstadoController;
use App\Modulos\Administracion\Http\Controllers\NumeracionController;
use App\Modulos\Administracion\Http\Controllers\ParametroController;
use App\Modulos\Administracion\Http\Controllers\PuntoNoRetornoController;
use App\Modulos\Administracion\Http\Controllers\RolController;
use App\Modulos\Administracion\Http\Controllers\TransicionController;
use App\Modulos\Administracion\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ADMINISTRACION: usuarios, roles, estados, parametros, numeraciones, puntos de no retorno y auditoria
|--------------------------------------------------------------------------
| Se incluye desde web.php dentro de la zona autenticada. Cada ruta exige su permiso 'administracion.<recurso>.<accion>'.
| Regla del proyecto: NO existen rutas de borrado; solo se cambia el estado (con motivo).
*/

// --- Usuarios ---
Route::get('/administracion/usuarios', [UsuarioController::class, 'index'])->middleware('permiso:administracion.usuarios.ver')->name('usuarios.index');
Route::get('/administracion/usuarios/nuevo', [UsuarioController::class, 'create'])->middleware('permiso:administracion.usuarios.crear')->name('usuarios.create');
Route::post('/administracion/usuarios', [UsuarioController::class, 'store'])->middleware('permiso:administracion.usuarios.crear')->name('usuarios.store');
Route::get('/administracion/usuarios/{usuario}/editar', [UsuarioController::class, 'edit'])->middleware('permiso:administracion.usuarios.modificar')->name('usuarios.edit');
Route::put('/administracion/usuarios/{usuario}', [UsuarioController::class, 'update'])->middleware('permiso:administracion.usuarios.modificar')->name('usuarios.update');
Route::post('/administracion/usuarios/{usuario}/estado', [UsuarioController::class, 'cambiarEstado'])->middleware('permiso:administracion.usuarios.cambiar_estado')->name('usuarios.estado');
Route::post('/administracion/usuarios/{usuario}/resetear-clave', [UsuarioController::class, 'resetearClave'])->middleware('permiso:administracion.usuarios.resetear_clave')->name('usuarios.resetear_clave');

// --- Roles y sus permisos ---
Route::get('/administracion/roles', [RolController::class, 'index'])->middleware('permiso:administracion.roles.ver')->name('roles.index');
Route::get('/administracion/roles/nuevo', [RolController::class, 'create'])->middleware('permiso:administracion.roles.crear')->name('roles.create');
Route::post('/administracion/roles', [RolController::class, 'store'])->middleware('permiso:administracion.roles.crear')->name('roles.store');
Route::get('/administracion/roles/{rol}/editar', [RolController::class, 'edit'])->middleware('permiso:administracion.roles.ver')->name('roles.edit');
Route::put('/administracion/roles/{rol}', [RolController::class, 'update'])->middleware('permiso:administracion.roles.modificar')->name('roles.update');
Route::post('/administracion/roles/{rol}/permisos', [RolController::class, 'permisos'])->middleware('permiso:administracion.roles.asignar_permisos')->name('roles.permisos');
Route::post('/administracion/roles/{rol}/estado', [RolController::class, 'cambiarEstado'])->middleware('permiso:administracion.roles.cambiar_estado')->name('roles.estado');

// --- Estados (catalogo) y transiciones (maquina de estados) ---
Route::get('/administracion/estados', [EstadoController::class, 'index'])->middleware('permiso:administracion.estados.ver')->name('estados.index');
Route::get('/administracion/estados/{entidad}', [EstadoController::class, 'show'])->where('entidad', '[a-z_]+')->middleware('permiso:administracion.estados.ver')->name('estados.show');
Route::post('/administracion/estados/{entidad}', [EstadoController::class, 'store'])->where('entidad', '[a-z_]+')->middleware('permiso:administracion.estados.crear')->name('estados.store');
Route::put('/administracion/estados/{entidad}/{estado}', [EstadoController::class, 'update'])->where('entidad', '[a-z_]+')->whereNumber('estado')->middleware('permiso:administracion.estados.modificar')->name('estados.update');
Route::post('/administracion/estados/{entidad}/{estado}/activo', [EstadoController::class, 'cambiarActivo'])->where('entidad', '[a-z_]+')->whereNumber('estado')->middleware('permiso:administracion.estados.modificar')->name('estados.activo');
Route::post('/administracion/estados/{entidad}/transiciones', [TransicionController::class, 'crear'])->where('entidad', '[a-z_]+')->middleware('permiso:administracion.estados.transiciones')->name('estados.transiciones.store');
Route::post('/administracion/estados/{entidad}/transiciones/{transicion}', [TransicionController::class, 'cambiar'])->where('entidad', '[a-z_]+')->whereNumber('transicion')->middleware('permiso:administracion.estados.transiciones')->name('estados.transiciones.update');

// --- Parametros y numeraciones ---
Route::get('/administracion/parametros', [ParametroController::class, 'index'])->middleware('permiso:administracion.parametros.ver')->name('parametros.index');
Route::put('/administracion/parametros/{parametro}', [ParametroController::class, 'update'])->middleware('permiso:administracion.parametros.modificar')->name('parametros.update');
Route::post('/administracion/parametros/{parametro}/restaurar', [ParametroController::class, 'restaurar'])->middleware('permiso:administracion.parametros.modificar')->name('parametros.restaurar');
Route::post('/administracion/parametros/{parametro}/estado', [ParametroController::class, 'cambiarEstado'])->middleware('permiso:administracion.parametros.modificar')->name('parametros.estado');
Route::get('/administracion/numeraciones', [NumeracionController::class, 'index'])->middleware('permiso:administracion.numeraciones.ver')->name('numeraciones.index');
Route::put('/administracion/numeraciones/{numeracion}', [NumeracionController::class, 'update'])->middleware('permiso:administracion.numeraciones.modificar')->name('numeraciones.update');

// --- Puntos de no retorno (reglas que bloquean la correccion) ---
Route::get('/administracion/puntos-no-retorno', [PuntoNoRetornoController::class, 'index'])->middleware('permiso:administracion.puntos_no_retorno.ver')->name('puntos_no_retorno.index');
Route::post('/administracion/puntos-no-retorno', [PuntoNoRetornoController::class, 'store'])->middleware('permiso:administracion.puntos_no_retorno.crear')->name('puntos_no_retorno.store');
Route::post('/administracion/puntos-no-retorno/{punto}/estado', [PuntoNoRetornoController::class, 'cambiarEstado'])->middleware('permiso:administracion.puntos_no_retorno.modificar')->name('puntos_no_retorno.estado');

// --- Auditoria (bitacora general; la ficha por registro esta en routes/nucleo.php) ---
Route::get('/administracion/auditoria', [AuditoriaController::class, 'index'])->middleware('permiso:administracion.auditoria.ver')->name('auditoria.index');

// Cola de integraciones con problemas (defecto #16): ver y cerrar con motivo; sin rutas de borrado.
Route::get('/administracion/integraciones', [\App\Modulos\Administracion\Http\Controllers\ColaIntegracionesController::class, 'index'])->middleware('permiso:administracion.integraciones.ver')->name('administracion.integraciones.index');
Route::post('/administracion/integraciones/{id}/cerrar', [\App\Modulos\Administracion\Http\Controllers\ColaIntegracionesController::class, 'cerrar'])->whereNumber('id')->middleware('permiso:administracion.integraciones.ver')->name('administracion.integraciones.cerrar');
