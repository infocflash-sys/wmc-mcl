<?php

use App\Modulos\Administracion\Http\Controllers\AuditoriaController;
use App\Modulos\Administracion\Http\Controllers\AutenticacionController;
use App\Modulos\Administracion\Http\Controllers\RolController;
use App\Modulos\Administracion\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas web de WMS MCL
|--------------------------------------------------------------------------
| Cada modulo (aereo, almacen, maritimo...) agrega su propio archivo/grupo de rutas.
| Regla: NO existen rutas de borrado (DELETE); solo se cambia el estado.
*/

// --- Acceso (publico) ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AutenticacionController::class, 'mostrarLogin'])->name('login');
    Route::post('/login', [AutenticacionController::class, 'ingresar'])->middleware(['throttle:' . config('seguridad.max_posts_por_minuto') . ',1', 'anti_bots'])->name('login.ingresar');
    Route::get('/captcha', fn () => response(\App\Nucleo\Seguridad\Captcha::generar(), 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'no-store']))
        ->middleware('throttle:30,1')->name('captcha');
});
// Recuperacion de clave por correo (publico)
Route::get('/recuperar-clave', [\App\Modulos\Administracion\Http\Controllers\RecuperacionClaveController::class, 'formularioSolicitud'])->name('clave.olvide');
Route::post('/recuperar-clave', [\App\Modulos\Administracion\Http\Controllers\RecuperacionClaveController::class, 'enviar'])->middleware(['throttle:' . config('seguridad.max_posts_por_minuto') . ',1', 'anti_bots'])->name('clave.enviar');
Route::get('/restablecer-clave/{token}', [\App\Modulos\Administracion\Http\Controllers\RecuperacionClaveController::class, 'formularioRestablecer'])->name('clave.restablecer');
Route::post('/restablecer-clave/{token}', [\App\Modulos\Administracion\Http\Controllers\RecuperacionClaveController::class, 'restablecer'])->name('clave.restablecer.guardar');
Route::post('/logout', [AutenticacionController::class, 'salir'])->middleware('auth')->name('logout');

// --- Zona autenticada ---
Route::middleware('auth')->group(function () {
    // Cuenta propia (sin permiso especial: cada usuario cambia su clave)
    Route::get('/cuenta/clave', [\App\Modulos\Administracion\Http\Controllers\CuentaController::class, 'formularioClave'])->name('cuenta.clave');
    Route::post('/cuenta/clave', [\App\Modulos\Administracion\Http\Controllers\CuentaController::class, 'guardarClave'])->name('cuenta.clave.guardar');

    Route::get('/', \App\Nucleo\Http\PanelController::class)->name('panel');

    // Administracion: usuarios
    Route::get('/administracion/usuarios', [UsuarioController::class, 'index'])
        ->middleware('permiso:administracion.usuarios.ver')->name('usuarios.index');
    Route::get('/administracion/usuarios/nuevo', [UsuarioController::class, 'create'])
        ->middleware('permiso:administracion.usuarios.crear')->name('usuarios.create');
    Route::post('/administracion/usuarios', [UsuarioController::class, 'store'])
        ->middleware('permiso:administracion.usuarios.crear')->name('usuarios.store');
    Route::get('/administracion/usuarios/{usuario}/editar', [UsuarioController::class, 'edit'])
        ->middleware('permiso:administracion.usuarios.modificar')->name('usuarios.edit');
    Route::put('/administracion/usuarios/{usuario}', [UsuarioController::class, 'update'])
        ->middleware('permiso:administracion.usuarios.modificar')->name('usuarios.update');
    Route::post('/administracion/usuarios/{usuario}/estado', [UsuarioController::class, 'cambiarEstado'])
        ->middleware('permiso:administracion.usuarios.cambiar_estado')->name('usuarios.estado');

    Route::post('/administracion/usuarios/{usuario}/resetear-clave', [UsuarioController::class, 'resetearClave'])
        ->middleware('permiso:administracion.usuarios.resetear_clave')->name('usuarios.resetear_clave');

    // Administracion: roles (ABM sin borrado) y auditoria (consulta)
    Route::get('/administracion/roles', [RolController::class, 'index'])
        ->middleware('permiso:administracion.roles.ver')->name('roles.index');
    Route::get('/administracion/roles/nuevo', [RolController::class, 'create'])
        ->middleware('permiso:administracion.roles.crear')->name('roles.create');
    Route::post('/administracion/roles', [RolController::class, 'store'])
        ->middleware('permiso:administracion.roles.crear')->name('roles.store');
    Route::get('/administracion/roles/{rol}/editar', [RolController::class, 'edit'])
        ->middleware('permiso:administracion.roles.ver')->name('roles.edit');
    Route::put('/administracion/roles/{rol}', [RolController::class, 'update'])
        ->middleware('permiso:administracion.roles.modificar')->name('roles.update');
    Route::post('/administracion/roles/{rol}/permisos', [RolController::class, 'permisos'])
        ->middleware('permiso:administracion.roles.asignar_permisos')->name('roles.permisos');
    Route::post('/administracion/roles/{rol}/estado', [RolController::class, 'cambiarEstado'])
        ->middleware('permiso:administracion.roles.cambiar_estado')->name('roles.estado');
    // Administracion: estados y maquina de estados (sin borrado: se desactiva)
    $E = \App\Modulos\Administracion\Http\Controllers\EstadoController::class;
    Route::get('/administracion/estados', [$E, 'index'])->middleware('permiso:administracion.estados.ver')->name('estados.index');
    Route::get('/administracion/estados/{entidad}', [$E, 'show'])->where('entidad', '[a-z_]+')->middleware('permiso:administracion.estados.ver')->name('estados.show');
    Route::post('/administracion/estados/{entidad}', [$E, 'store'])->where('entidad', '[a-z_]+')->middleware('permiso:administracion.estados.crear')->name('estados.store');
    Route::put('/administracion/estados/{entidad}/{estado}', [$E, 'update'])->where('entidad', '[a-z_]+')->whereNumber('estado')->middleware('permiso:administracion.estados.modificar')->name('estados.update');
    Route::post('/administracion/estados/{entidad}/{estado}/activo', [$E, 'cambiarActivo'])->where('entidad', '[a-z_]+')->whereNumber('estado')->middleware('permiso:administracion.estados.modificar')->name('estados.activo');
    Route::post('/administracion/estados/{entidad}/transiciones', [$E, 'crearTransicion'])->where('entidad', '[a-z_]+')->middleware('permiso:administracion.estados.transiciones')->name('estados.transiciones.store');
    Route::post('/administracion/estados/{entidad}/transiciones/{transicion}', [$E, 'cambiarTransicion'])->where('entidad', '[a-z_]+')->whereNumber('transicion')->middleware('permiso:administracion.estados.transiciones')->name('estados.transiciones.update');

    // Administracion: parametros y numeraciones (sin borrado)
    $P = \App\Modulos\Administracion\Http\Controllers\ParametroController::class;
    Route::get('/administracion/parametros', [$P, 'index'])->middleware('permiso:administracion.parametros.ver')->name('parametros.index');
    Route::put('/administracion/parametros/{parametro}', [$P, 'update'])->middleware('permiso:administracion.parametros.modificar')->name('parametros.update');
    Route::post('/administracion/parametros/{parametro}/restaurar', [$P, 'restaurar'])->middleware('permiso:administracion.parametros.modificar')->name('parametros.restaurar');
    Route::post('/administracion/parametros/{parametro}/estado', [$P, 'cambiarEstado'])->middleware('permiso:administracion.parametros.modificar')->name('parametros.estado');
    $N = \App\Modulos\Administracion\Http\Controllers\NumeracionController::class;
    Route::get('/administracion/numeraciones', [$N, 'index'])->middleware('permiso:administracion.numeraciones.ver')->name('numeraciones.index');
    Route::put('/administracion/numeraciones/{numeracion}', [$N, 'update'])->middleware('permiso:administracion.numeraciones.modificar')->name('numeraciones.update');

    // Correccion controlada (generica; el permiso lo declara cada entidad) y sus puntos de no retorno
    Route::post('/correcciones/revertir/{correccion}', [\App\Modulos\Administracion\Http\Controllers\AuditoriaRegistroController::class, 'revertir'])->whereNumber('correccion')->name('correcciones.revertir');
    Route::get('/auditoria/{tabla}/{id}', [\App\Modulos\Administracion\Http\Controllers\AuditoriaRegistroController::class, 'show'])->where('tabla', '[a-z_]+')->whereNumber('id')
        ->middleware('permiso:administracion.auditoria.ver')->name('auditoria.registro');
    $C = \App\Nucleo\Http\CorreccionController::class;
    Route::get('/correcciones/{entidad}/{id}', [$C, 'show'])->where('entidad', '[a-z_]+')->whereNumber('id')->name('correcciones.show');
    Route::post('/correcciones/{entidad}/{id}', [$C, 'aplicar'])->where('entidad', '[a-z_]+')->whereNumber('id')->name('correcciones.aplicar');
    Route::post('/correcciones/{entidad}/{id}/estado', [$C, 'forzarEstado'])->where('entidad', '[a-z_]+')->whereNumber('id')->name('correcciones.estado');
    $Pn = \App\Modulos\Administracion\Http\Controllers\PuntoNoRetornoController::class;
    Route::get('/administracion/puntos-no-retorno', [$Pn, 'index'])->middleware('permiso:administracion.puntos_no_retorno.ver')->name('puntos_no_retorno.index');
    Route::post('/administracion/puntos-no-retorno', [$Pn, 'store'])->middleware('permiso:administracion.puntos_no_retorno.crear')->name('puntos_no_retorno.store');
    Route::post('/administracion/puntos-no-retorno/{punto}/estado', [$Pn, 'cambiarEstado'])->middleware('permiso:administracion.puntos_no_retorno.modificar')->name('puntos_no_retorno.estado');

    Route::get('/administracion/auditoria', [AuditoriaController::class, 'index'])
        ->middleware('permiso:administracion.auditoria.ver')->name('auditoria.index');
});

// --- Modulos (cada uno en su archivo de rutas, dentro de la zona autenticada) ---
Route::middleware('auth')->group(base_path('routes/maestros.php'));
Route::middleware('auth')->group(base_path('routes/aereo.php'));
