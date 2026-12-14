<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias para proteger rutas por permiso: ->middleware('permiso:modulo.recurso.accion')
        $middleware->alias([
            'anti_bots' => \App\Nucleo\Seguridad\ProtegerFormularioPublico::class,
            'permiso' => \App\Modulos\Administracion\Http\Middleware\VerificarPermiso::class,
        ]);
        // Cabeceras de seguridad (CSP, anti-clickjacking, no-store) en toda respuesta web.
        $middleware->appendToGroup('web', \App\Nucleo\Seguridad\CabecerasSeguridad::class);
        // Clave inicial/temporal: obliga a cambiarla antes de usar el sistema.
        $middleware->appendToGroup('web', \App\Modulos\Administracion\Http\Middleware\ExigirCambioClave::class);
        // Quien ya inició sesion y entra a /login va al panel.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('panel'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
