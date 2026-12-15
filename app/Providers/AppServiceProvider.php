<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/** Proveedor de servicios de la aplicacion. Hoy no registra nada propio: los modulos se enganchan por rutas, rasgos y configuracion. */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
