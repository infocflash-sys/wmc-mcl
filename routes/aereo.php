<?php

use App\Modulos\Aereo\Http\Controllers\BookingController;
use App\Modulos\Aereo\Http\Controllers\GuiaController;
use App\Modulos\Aereo\Http\Controllers\HoldController;
use App\Modulos\Aereo\Http\Controllers\MoverGuiasController;
use App\Modulos\Aereo\Http\Controllers\RecepcionController;
use App\Modulos\Aereo\Http\Controllers\RetiroController;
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

// Catalogos de configuracion del aereo (tipos de booking y de carga): alta, edicion y cambio de estado. Sin borrado.
foreach (['tipos_booking' => ['tipos-booking', \App\Modulos\Aereo\Http\Controllers\TipoBookingController::class], 'tipos_carga' => ['tipos-carga', \App\Modulos\Aereo\Http\Controllers\TipoCargaController::class]] as $recurso => [$url, $controlador]) {
    $permiso = 'aereo.' . $recurso;
    Route::get("/aereo/configuracion/$url", [$controlador, 'index'])->middleware("permiso:$permiso.ver")->name("$recurso.index");
    Route::get("/aereo/configuracion/$url/nuevo", [$controlador, 'create'])->middleware("permiso:$permiso.crear")->name("$recurso.create");
    Route::post("/aereo/configuracion/$url", [$controlador, 'store'])->middleware("permiso:$permiso.crear")->name("$recurso.store");
    Route::get("/aereo/configuracion/$url/{id}/editar", [$controlador, 'edit'])->whereNumber('id')->middleware("permiso:$permiso.modificar")->name("$recurso.edit");
    Route::put("/aereo/configuracion/$url/{id}", [$controlador, 'update'])->whereNumber('id')->middleware("permiso:$permiso.modificar")->name("$recurso.update");
    Route::post("/aereo/configuracion/$url/{id}/estado", [$controlador, 'cambiarEstado'])->whereNumber('id')->middleware("permiso:$permiso.cambiar_estado")->name("$recurso.estado");
}

// Configuracion aerea de un cliente (una fila por cliente).
Route::get('/aereo/clientes/{id}/configuracion', [\App\Modulos\Aereo\Http\Controllers\ClienteConfigAereoController::class, 'edit'])->whereNumber('id')
    ->middleware('permiso:aereo.clientes_config.ver')->name('aereo.clientes.config');
Route::put('/aereo/clientes/{id}/configuracion', [\App\Modulos\Aereo\Http\Controllers\ClienteConfigAereoController::class, 'update'])->whereNumber('id')
    ->middleware('permiso:aereo.clientes_config.modificar')->name('aereo.clientes.config.guardar');

// Holds de carga (retencion por la autoridad): alta sobre una guia, foto versionada, instruccion y liberacion.
Route::get('/aereo/holds', [HoldController::class, 'index'])->middleware('permiso:aereo.holds.ver')->name('aereo.holds.index');
Route::get('/aereo/holds/sin-resolver', [\App\Modulos\Aereo\Http\Controllers\HoldsSinResolverController::class, 'index'])->middleware('permiso:aereo.holds.ver')->name('aereo.holds.sin_resolver');
Route::get('/aereo/holds/nuevo', [HoldController::class, 'create'])->middleware('permiso:aereo.holds.crear')->name('aereo.holds.create');
Route::post('/aereo/holds', [HoldController::class, 'store'])->middleware('permiso:aereo.holds.crear')->name('aereo.holds.store');
Route::get('/aereo/holds/{id}', [HoldController::class, 'show'])->whereNumber('id')->middleware('permiso:aereo.holds.ver')->name('aereo.holds.show');
Route::post('/aereo/holds/{id}/accion', [HoldController::class, 'accion'])->whereNumber('id')->name('aereo.holds.accion');
Route::post('/aereo/holds/{id}/foto', [HoldController::class, 'subirFoto'])->whereNumber('id')->middleware('permiso:aereo.holds.modificar')->name('aereo.holds.foto');
Route::post('/aereo/holds/{id}/instruccion', [HoldController::class, 'instruir'])->whereNumber('id')->middleware('permiso:aereo.holds.cambiar_estado')->name('aereo.holds.instruccion');
Route::post('/aereo/holds/{id}/liberar', [HoldController::class, 'liberar'])->whereNumber('id')->middleware('permiso:aereo.holds.cambiar_estado')->name('aereo.holds.liberar');

// Ordenes de retiro (PU): alta, edicion en borrador, lineas (agregar / anular con motivo) y acciones de estado. Sin borrado.
Route::get('/aereo/retiros', [RetiroController::class, 'index'])->middleware('permiso:aereo.retiros.ver')->name('aereo.retiros.index');
Route::get('/aereo/retiros/nuevo', [RetiroController::class, 'create'])->middleware('permiso:aereo.retiros.crear')->name('aereo.retiros.create');
Route::post('/aereo/retiros', [RetiroController::class, 'store'])->middleware('permiso:aereo.retiros.crear')->name('aereo.retiros.store');
Route::get('/aereo/retiros/{id}', [RetiroController::class, 'show'])->whereNumber('id')->middleware('permiso:aereo.retiros.ver')->name('aereo.retiros.show');
Route::get('/aereo/retiros/{id}/editar', [RetiroController::class, 'edit'])->whereNumber('id')->middleware('permiso:aereo.retiros.modificar')->name('aereo.retiros.edit');
Route::put('/aereo/retiros/{id}', [RetiroController::class, 'update'])->whereNumber('id')->middleware('permiso:aereo.retiros.modificar')->name('aereo.retiros.update');
Route::post('/aereo/retiros/{id}/accion', [RetiroController::class, 'accion'])->whereNumber('id')->name('aereo.retiros.accion');
Route::post('/aereo/retiros/{id}/lineas', [RetiroController::class, 'agregarLinea'])->whereNumber('id')->middleware('permiso:aereo.retiros.modificar')->name('aereo.retiros.lineas.agregar');
Route::post('/aereo/retiros/{id}/lineas/{lineaId}/anular', [RetiroController::class, 'anularLinea'])->whereNumber(['id', 'lineaId'])->middleware('permiso:aereo.retiros.cambiar_estado')->name('aereo.retiros.lineas.anular');
// Cambio de vuelo de una guia (con motivo): mueve tambien sus ULD segun las reglas de la referencia.
Route::post('/aereo/guias/{id}/mover', [MoverGuiasController::class, 'mover'])->whereNumber('id')->middleware('permiso:aereo.guias.modificar')->name('aereo.guias.mover');
