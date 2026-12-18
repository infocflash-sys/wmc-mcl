<?php

use App\Modulos\Administracion\Http\Controllers\AutenticacionController;
use App\Modulos\Administracion\Http\Controllers\RecuperacionClaveController;
use App\Modulos\Administracion\Http\Controllers\SegundoFactorIngresoController;
use App\Nucleo\Seguridad\Captcha;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ACCESO: rutas publicas de ingreso, captcha, recuperacion de clave y salida
|--------------------------------------------------------------------------
| Se incluye desde web.php SIN exigir sesion. Los POST publicos llevan limite por IP ('throttle') y la defensa
| anti-robots ('anti_bots': User-Agent, trampa invisible y token de tiempo). Ver docs/SEGURIDAD.md.
*/
$limitePorMinuto = 'throttle:' . config('seguridad.max_posts_por_minuto') . ',1';

// Idioma de la interfaz (banderas de la barra superior y del acceso): publico, recuerda la eleccion.
Route::get('/idioma/{codigo}', [\App\Nucleo\Idioma\IdiomaController::class, 'cambiar'])->whereIn('codigo', ['es', 'en'])->name('idioma.cambiar');

// Ingreso: solo para quien aun no inicio sesion
Route::middleware('guest')->group(function () use ($limitePorMinuto) {
    Route::get('/login', [AutenticacionController::class, 'mostrarLogin'])->name('login');
    Route::post('/login', [AutenticacionController::class, 'ingresar'])->middleware([$limitePorMinuto, 'anti_bots'])->name('login.ingresar');
    // Segundo paso del ingreso (codigo TOTP o de respaldo); limite por usuario+IP dentro del controlador
    Route::get('/login/segundo-factor', [SegundoFactorIngresoController::class, 'mostrar'])->name('login.segundo_factor');
    Route::post('/login/segundo-factor', [SegundoFactorIngresoController::class, 'verificar'])->middleware([$limitePorMinuto, 'anti_bots'])->name('login.segundo_factor.verificar');
    // Imagen del captcha (SVG de un solo uso, sin texto legible)
    Route::get('/captcha', fn () => response(Captcha::generar(), 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'no-store']))
        ->middleware('throttle:30,1')->name('captcha');
});

// Recuperacion de clave por correo (enlace de un solo uso)
Route::get('/recuperar-clave', [RecuperacionClaveController::class, 'formularioSolicitud'])->name('clave.olvide');
Route::post('/recuperar-clave', [RecuperacionClaveController::class, 'enviar'])->middleware([$limitePorMinuto, 'anti_bots'])->name('clave.enviar');
Route::get('/restablecer-clave/{token}', [RecuperacionClaveController::class, 'formularioRestablecer'])->name('clave.restablecer');
Route::post('/restablecer-clave/{token}', [RecuperacionClaveController::class, 'restablecer'])->name('clave.restablecer.guardar');

// Salida (requiere sesion)
Route::post('/logout', [AutenticacionController::class, 'salir'])->middleware('auth')->name('logout');
