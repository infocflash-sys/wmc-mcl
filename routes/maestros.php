<?php

use App\Modulos\Maestros\Http\Controllers\AerolineaController;
use App\Modulos\Maestros\Http\Controllers\AeropuertoController;
use App\Modulos\Maestros\Http\Controllers\ClienteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas del modulo MAESTROS (cargadas desde web.php dentro del grupo autenticado)
|--------------------------------------------------------------------------
| Cada catalogo tiene: listado, alta, edicion y cambio de estado. NO hay ruta de borrado.
| Agregar un catalogo nuevo = una linea en este arreglo + su controlador.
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

// Ficha del cliente: contactos, direcciones y notas (se ve con 'ver', se edita con 'modificar'). Sin borrado.
$F = \App\Modulos\Maestros\Http\Controllers\ClienteFichaController::class;
Route::get('/maestros/clientes/{id}', [$F, 'show'])->whereNumber('id')->middleware('permiso:maestros.clientes.ver')->name('clientes.show');
Route::put('/maestros/clientes/{id}/notas', [$F, 'notas'])->whereNumber('id')->middleware('permiso:maestros.clientes.modificar')->name('clientes.notas');
Route::post('/maestros/clientes/{id}/contactos', [$F, 'guardarContacto'])->whereNumber('id')->middleware('permiso:maestros.clientes.modificar')->name('clientes.contactos.store');
Route::put('/maestros/clientes/{id}/contactos/{contacto}', [$F, 'guardarContacto'])->whereNumber(['id', 'contacto'])->middleware('permiso:maestros.clientes.modificar')->name('clientes.contactos.update');
Route::post('/maestros/clientes/{id}/contactos/{contacto}/estado', [$F, 'estadoContacto'])->whereNumber(['id', 'contacto'])->middleware('permiso:maestros.clientes.modificar')->name('clientes.contactos.estado');
Route::post('/maestros/clientes/{id}/direcciones', [$F, 'guardarDireccion'])->whereNumber('id')->middleware('permiso:maestros.clientes.modificar')->name('clientes.direcciones.store');
Route::put('/maestros/clientes/{id}/direcciones/{direccion}', [$F, 'guardarDireccion'])->whereNumber(['id', 'direccion'])->middleware('permiso:maestros.clientes.modificar')->name('clientes.direcciones.update');
Route::post('/maestros/clientes/{id}/direcciones/{direccion}/estado', [$F, 'estadoDireccion'])->whereNumber(['id', 'direccion'])->middleware('permiso:maestros.clientes.modificar')->name('clientes.direcciones.estado');
