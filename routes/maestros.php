<?php

use App\Modulos\Maestros\Http\Controllers\AerolineaController;
use App\Modulos\Maestros\Http\Controllers\AeropuertoController;
use App\Modulos\Maestros\Http\Controllers\ClienteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MAESTROS: catalogos compartidos (clientes, aerolineas, aeropuertos)
|--------------------------------------------------------------------------
| Se incluye desde web.php dentro de la zona autenticada. Cada catalogo tiene listado, alta, edicion y cambio
| de estado; NO hay ruta de borrado. Agregar un catalogo nuevo = una linea en este arreglo + su controlador.
| La ficha del cliente (contactos, direcciones, notas) esta en routes/maestros_ficha_cliente.php.
*/
$catalogos = [
    'clientes' => ClienteController::class,
    'aerolineas' => AerolineaController::class,
    'aeropuertos' => AeropuertoController::class,
];

foreach ($catalogos as $recurso => $controlador) {
    $permiso = "maestros.$recurso";

    Route::get("/maestros/$recurso", [$controlador, 'index'])->middleware("permiso:$permiso.ver")->name("$recurso.index");
    Route::get("/maestros/$recurso/nuevo", [$controlador, 'create'])->middleware("permiso:$permiso.crear")->name("$recurso.create");
    Route::post("/maestros/$recurso", [$controlador, 'store'])->middleware("permiso:$permiso.crear")->name("$recurso.store");
    Route::get("/maestros/$recurso/{id}/editar", [$controlador, 'edit'])->whereNumber('id')->middleware("permiso:$permiso.modificar")->name("$recurso.edit");
    Route::put("/maestros/$recurso/{id}", [$controlador, 'update'])->whereNumber('id')->middleware("permiso:$permiso.modificar")->name("$recurso.update");
    Route::post("/maestros/$recurso/{id}/estado", [$controlador, 'cambiarEstado'])->whereNumber('id')->middleware("permiso:$permiso.cambiar_estado")->name("$recurso.estado");
}
