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
        // Idioma de la interfaz (es/en): traduce la respuesta HTML cuando se eligio ingles.
        $middleware->appendToGroup('web', \App\Nucleo\Idioma\FijarIdioma::class);
        // Clave inicial/temporal: obliga a cambiarla antes de usar el sistema.
        $middleware->appendToGroup('web', \App\Modulos\Administracion\Http\Middleware\ExigirCambioClave::class);
        // Roles que exigen segundo factor (TOTP) y todavia no lo activaron: solo pueden ir a activarlo.
        $middleware->appendToGroup('web', \App\Modulos\Administracion\Http\Middleware\ExigirSegundoFactor::class);
        // Quien ya inició sesion y entra a /login va al panel.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('panel'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Todo acceso denegado (403) queda en la auditoria con quien, que ruta y que permiso faltaba. Nunca debe romper la respuesta.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, Request $peticion) {
            if ($e->getStatusCode() === 403) {
                try {
                    \App\Nucleo\Auditoria\ServicioAuditoria::registrar('acceso_denegado', 'seguridad', null, null, [
                        'metodo' => $peticion->method(), 'ruta' => $peticion->path(), 'permiso_requerido' => $peticion->attributes->get('permiso_requerido'),
                    ]);
                } catch (\Throwable) {
                }
            }

            return null;   // sigue el manejo normal de la respuesta
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
