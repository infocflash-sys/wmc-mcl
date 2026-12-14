<?php

use App\Modulos\Aereo\Http\Controllers\BookingController;
use App\Modulos\Aereo\Http\Controllers\GuiaController;
use App\Modulos\Aereo\Http\Controllers\RecepcionController;
use App\Modulos\Aereo\Http\Controllers\VueloController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas del modulo CARGA AEREA (cargadas desde web.php dentro del grupo autenticado)
|--------------------------------------------------------------------------
| Regla del proyecto: NO hay rutas de borrado. Lo mas fuerte es una accion de estado
| (cancelar / anular) que exige motivo y queda en el historial y la auditoria.
*/
$recursos = [
    'vuelos' => VueloController::class,
    'bookings' => BookingController::class,
    'guias' => GuiaController::class,
    'recepciones' => RecepcionController::class,
];

foreach ($recursos as $recurso => $controlador) {
    $p = "aereo.$recurso";
    $url = "/aereo/$recurso";

    Route::get($url, [$controlador, 'index'])->middleware("permiso:$p.ver")->name("$p.index");
    Route::get("$url/nuevo", [$controlador, 'create'])->middleware("permiso:$p.crear")->name("$p.create");
    Route::post($url, [$controlador, 'store'])->middleware("permiso:$p.crear")->name("$p.store");
    Route::get("$url/{id}", [$controlador, 'show'])->whereNumber('id')->middleware("permiso:$p.ver")->name("$p.show");
    // La accion de estado valida su permiso dentro (Acciones::ejecutar) segun la entidad.
    Route::post("$url/{id}/accion", [$controlador, 'accion'])->whereNumber('id')->name("$p.accion");

    // Las recepciones no se editan: su contenido son los bultos.
    if ($recurso !== 'recepciones') {
        Route::get("$url/{id}/editar", [$controlador, 'edit'])->whereNumber('id')->middleware("permiso:$p.modificar")->name("$p.edit");
        Route::put("$url/{id}", [$controlador, 'update'])->whereNumber('id')->middleware("permiso:$p.modificar")->name("$p.update");
    }
}

// Guias: aprobacion del peso cobrable atipico (permiso propio).
Route::post('/aereo/guias/{id}/aprobar-cobrable', [GuiaController::class, 'aprobarCobrable'])->whereNumber('id')
    ->middleware('permiso:aereo.guias.aprobar_cobrable')->name('aereo.guias.aprobar_cobrable');

// Recepciones: registro y anulacion de bultos.
Route::post('/aereo/recepciones/{id}/bultos', [RecepcionController::class, 'registrarBultos'])->whereNumber('id')
    ->middleware('permiso:aereo.bultos.crear')->name('aereo.recepciones.bultos');
Route::post('/aereo/recepciones/{id}/bultos/{bultoId}/anular', [RecepcionController::class, 'anularBulto'])->whereNumber(['id', 'bultoId'])
    ->middleware('permiso:aereo.bultos.cambiar_estado')->name('aereo.recepciones.bultos.anular');
