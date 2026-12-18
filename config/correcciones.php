<?php

/*
|--------------------------------------------------------------------------
| Proveedores de definiciones de CORRECCION CONTROLADA
|--------------------------------------------------------------------------
| Cada modulo declara que entidades se pueden corregir, con que campos (lista blanca), que permiso hace falta y que
| reglas de negocio validan cada cambio. Agregar un modulo = agregar su clase aqui (solo nombres de clase, para que
| `config:cache` funcione). Ver App\Nucleo\Correcciones\ServicioCorrecciones.
*/
return [
    'proveedores' => [
        \App\Modulos\Aereo\Correcciones\DefinicionesAereo::class,
        \App\Modulos\Aereo\Correcciones\DefinicionesAereoExtra::class,
        \App\Modulos\Almacen\Correcciones\DefinicionesAlmacen::class,
        \App\Modulos\Avianca\Correcciones\DefinicionesAvianca::class,
        \App\Modulos\Transporte\Correcciones\DefinicionesTransporte::class,
    ],
];
