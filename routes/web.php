<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas web de WMS MCL: INDICE
|--------------------------------------------------------------------------
| Este archivo solo decide que archivo de rutas se carga y con que proteccion. Cada archivo agrupa una funcion:
|
|   acceso.php                 ingreso, captcha, recuperacion de clave y salida (publicas)
|   nucleo.php                 panel, cuenta propia, correccion controlada, ficha de auditoria por registro
|   administracion.php         usuarios, roles, estados, parametros, numeraciones, puntos de no retorno, auditoria
|   maestros.php               catalogos compartidos (clientes, aerolineas, aeropuertos)
|   maestros_ficha_cliente.php ficha del cliente (contactos, direcciones, notas)
|   aereo.php                  modulo de carga aerea
|
| Un modulo nuevo (almacen, maritimo...) agrega su propio archivo y UNA linea aqui.
| Regla del proyecto: NO existen rutas de borrado (DELETE); solo se cambia el estado, con motivo.
*/

// Publicas (no exigen sesion)
Route::group([], base_path('routes/acceso.php'));

// Zona autenticada
foreach (['nucleo', 'administracion', 'maestros', 'maestros_ficha_cliente', 'aereo', 'aereo_manifiestos', 'almacen', 'mantenimiento', 'portal', 'avianca', 'kpi', 'transporte', 'aereo_liquidaciones', 'cuenta_corriente', 'screening_correos', 'ventas', 'aereo_tablero', 'transporte_programa'] as $archivo) {
    Route::middleware('auth')->group(base_path("routes/{$archivo}.php"));
}
