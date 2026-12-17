<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/** Proveedor de servicios de la aplicacion: registra los alias de los modelos con documentos; el resto se engancha por rutas, rasgos y configuracion. */
class AppServiceProvider extends ServiceProvider
{
    /** Nada que registrar en el contenedor por ahora. */
    public function register(): void
    {
        //
    }

    /** Alias cortos de los modelos que tienen documentos: la tabla `documentos` guarda el alias, no el nombre de la clase. */
    public function boot(): void
    {
        Relation::morphMap(['hold' => \App\Modulos\Aereo\Modelos\Hold::class, 'manifiesto' => \App\Modulos\Aereo\Modelos\Manifiesto::class, 'pedido_retiro' => \App\Modulos\Aereo\Modelos\PedidoRetiro::class, 'guia' => \App\Modulos\Aereo\Modelos\Guia::class, 'screening' => \App\Modulos\Aereo\Modelos\Screening::class]);
    }
}
