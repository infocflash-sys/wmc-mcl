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

    // Administracion: roles (consulta) y auditoria (consulta)
    Route::get('/administracion/roles', [RolController::class, 'index'])
        ->middleware('permiso:administracion.roles.ver')->name('roles.index');
    Route::get('/administracion/auditoria', [AuditoriaController::class, 'index'])
        ->middleware('permiso:administracion.auditoria.ver')->name('auditoria.index');
});

// --- Modulos (cada uno en su archivo de rutas, dentro de la zona autenticada) ---
Route::middleware('auth')->group(base_path('routes/maestros.php'));
Route::middleware('auth')->group(base_path('routes/aereo.php'));
