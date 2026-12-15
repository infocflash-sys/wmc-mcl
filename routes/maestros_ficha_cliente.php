<?php

use App\Modulos\Maestros\Http\Controllers\ClienteContactoController;
use App\Modulos\Maestros\Http\Controllers\ClienteDireccionController;
use App\Modulos\Maestros\Http\Controllers\ClienteFichaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MAESTROS: ficha del cliente (datos, contactos, direcciones y notas)
|--------------------------------------------------------------------------
| Se incluye desde web.php dentro de la zona autenticada. La ficha se ve con 'maestros.clientes.ver' y se edita con
| 'maestros.clientes.modificar'. Sin borrado: contactos y direcciones se desactivan con motivo.
*/

// Ficha y notas internas
Route::get('/maestros/clientes/{id}', [ClienteFichaController::class, 'show'])->whereNumber('id')->middleware('permiso:maestros.clientes.ver')->name('clientes.show');
Route::put('/maestros/clientes/{id}/notas', [ClienteFichaController::class, 'notas'])->whereNumber('id')->middleware('permiso:maestros.clientes.modificar')->name('clientes.notas');

// Contactos
Route::post('/maestros/clientes/{id}/contactos', [ClienteContactoController::class, 'guardar'])->whereNumber('id')->middleware('permiso:maestros.clientes.modificar')->name('clientes.contactos.store');
Route::put('/maestros/clientes/{id}/contactos/{contacto}', [ClienteContactoController::class, 'guardar'])->whereNumber(['id', 'contacto'])->middleware('permiso:maestros.clientes.modificar')->name('clientes.contactos.update');
Route::post('/maestros/clientes/{id}/contactos/{contacto}/estado', [ClienteContactoController::class, 'estado'])->whereNumber(['id', 'contacto'])->middleware('permiso:maestros.clientes.modificar')->name('clientes.contactos.estado');

// Direcciones
Route::post('/maestros/clientes/{id}/direcciones', [ClienteDireccionController::class, 'guardar'])->whereNumber('id')->middleware('permiso:maestros.clientes.modificar')->name('clientes.direcciones.store');
Route::put('/maestros/clientes/{id}/direcciones/{direccion}', [ClienteDireccionController::class, 'guardar'])->whereNumber(['id', 'direccion'])->middleware('permiso:maestros.clientes.modificar')->name('clientes.direcciones.update');
Route::post('/maestros/clientes/{id}/direcciones/{direccion}/estado', [ClienteDireccionController::class, 'estado'])->whereNumber(['id', 'direccion'])->middleware('permiso:maestros.clientes.modificar')->name('clientes.direcciones.estado');
