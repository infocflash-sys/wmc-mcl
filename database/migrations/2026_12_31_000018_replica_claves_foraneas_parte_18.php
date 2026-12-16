<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 18).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('bodega_ordenes_desarmado_awbs', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0xblp5x')->references('id')->on('bodega_ordenes');
        });
        Schema::table('bodega_ordenes_wr_servicios', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1p6v218')->references('id')->on('bodega_ordenes');
            $t->foreign('tarifa_id', 'fk_08waorr')->references('id')->on('bodega_tarifa_tarifario');
        });
        Schema::table('bodega_tarifa_tarifario', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1hj4pwh')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1boi3ol')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0x6ypfw')->references('id')->on('usuarios');
        });
        Schema::table('kpi_costos_cargos', function (Blueprint $t) {
            $t->foreign('linea_id', 'fk_0qo4weu')->references('id')->on('kpi_costos_lineas');
            $t->foreign('estado_id', 'fk_0pihqfl')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_18c2sph')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0ezz1rw')->references('id')->on('usuarios');
        });
        Schema::table('kpi_costos_dia', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_07hsgl2')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1dza04y')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1hc49yz')->references('id')->on('usuarios');
        });
        Schema::table('kpi_costos_dia_manual', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1wjhtw9')->references('id')->on('kpi_costos_dia');
            $t->foreign('cargo_id', 'fk_0uejm77')->references('id')->on('kpi_costos_cargos');
            $t->foreign('linea_id', 'fk_1mpf45w')->references('id')->on('kpi_costos_lineas');
        });
        Schema::table('kpi_costos_lineas', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_12x2g7a')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_13nqwsi')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0fu1xjf')->references('id')->on('usuarios');
        });
        Schema::table('kpi_costos_pedidos', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1duue9m')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1nh2ry6')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1f5s5dj')->references('id')->on('usuarios');
        });
        Schema::table('kpi_guias', function (Blueprint $t) {
            $t->foreign('fila_id', 'fk_0qyik9d')->references('id')->on('kpi_guias');
            $t->foreign('booking_id', 'fk_08komwq')->references('id')->on('aereo_bookings_firebase');
            $t->foreign('cliente_id', 'fk_16mvf8v')->references('id')->on('clientes_firebase');
            $t->foreign('vuelo_id', 'fk_05otqmu')->references('id')->on('aereo_vuelos_firebase');
            $t->foreign('estado_id', 'fk_141up17')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0tpokov')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1ewvwd2')->references('id')->on('usuarios');
        });
        Schema::table('kpi_hechos_recepcion', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1o0wpst')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_17f12zd')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0ik25rk')->references('id')->on('usuarios');
        });
        Schema::table('kpi_meta', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0iacu9b')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_116iffv')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1cabgua')->references('id')->on('usuarios');
        });
        Schema::table('kpi_metas', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_0tvhbu0')->references('id')->on('integ_hoja_sincronizacion_configs');
            $t->foreign('estado_id', 'fk_1rta6qk')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1piao0o')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_11phbkh')->references('id')->on('usuarios');
        });
        Schema::table('kpi_pedidos', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_17737ci')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_130fwom')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0o7w16n')->references('id')->on('usuarios');
        });
        Schema::table('personal_acciones', function (Blueprint $t) {
            $t->foreign('jefe_id', 'fk_15xnu8z')->references('id')->on('acceso_usuario_roles');
            $t->foreign('por_uid_id', 'fk_1faxsit')->references('id')->on('acceso_usuario_roles');
            $t->foreign('fichaje_id', 'fk_1n3s7lx')->references('id')->on('personal_fichajes');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('bodega_ordenes_desarmado_awbs', function (Blueprint $t) {
            $t->dropForeign('fk_0xblp5x');
        });
        Schema::table('bodega_ordenes_wr_servicios', function (Blueprint $t) {
            $t->dropForeign('fk_1p6v218');
            $t->dropForeign('fk_08waorr');
        });
        Schema::table('bodega_tarifa_tarifario', function (Blueprint $t) {
            $t->dropForeign('fk_1hj4pwh');
            $t->dropForeign('fk_1boi3ol');
            $t->dropForeign('fk_0x6ypfw');
        });
        Schema::table('kpi_costos_cargos', function (Blueprint $t) {
            $t->dropForeign('fk_0qo4weu');
            $t->dropForeign('fk_0pihqfl');
            $t->dropForeign('fk_18c2sph');
            $t->dropForeign('fk_0ezz1rw');
        });
        Schema::table('kpi_costos_dia', function (Blueprint $t) {
            $t->dropForeign('fk_07hsgl2');
            $t->dropForeign('fk_1dza04y');
            $t->dropForeign('fk_1hc49yz');
        });
        Schema::table('kpi_costos_dia_manual', function (Blueprint $t) {
            $t->dropForeign('fk_1wjhtw9');
            $t->dropForeign('fk_0uejm77');
            $t->dropForeign('fk_1mpf45w');
        });
        Schema::table('kpi_costos_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_12x2g7a');
            $t->dropForeign('fk_13nqwsi');
            $t->dropForeign('fk_0fu1xjf');
        });
        Schema::table('kpi_costos_pedidos', function (Blueprint $t) {
            $t->dropForeign('fk_1duue9m');
            $t->dropForeign('fk_1nh2ry6');
            $t->dropForeign('fk_1f5s5dj');
        });
        Schema::table('kpi_guias', function (Blueprint $t) {
            $t->dropForeign('fk_0qyik9d');
            $t->dropForeign('fk_08komwq');
            $t->dropForeign('fk_16mvf8v');
            $t->dropForeign('fk_05otqmu');
            $t->dropForeign('fk_141up17');
            $t->dropForeign('fk_0tpokov');
            $t->dropForeign('fk_1ewvwd2');
        });
        Schema::table('kpi_hechos_recepcion', function (Blueprint $t) {
            $t->dropForeign('fk_1o0wpst');
            $t->dropForeign('fk_17f12zd');
            $t->dropForeign('fk_0ik25rk');
        });
        Schema::table('kpi_meta', function (Blueprint $t) {
            $t->dropForeign('fk_0iacu9b');
            $t->dropForeign('fk_116iffv');
            $t->dropForeign('fk_1cabgua');
        });
        Schema::table('kpi_metas', function (Blueprint $t) {
            $t->dropForeign('fk_0tvhbu0');
            $t->dropForeign('fk_1rta6qk');
            $t->dropForeign('fk_1piao0o');
            $t->dropForeign('fk_11phbkh');
        });
        Schema::table('kpi_pedidos', function (Blueprint $t) {
            $t->dropForeign('fk_17737ci');
            $t->dropForeign('fk_130fwom');
            $t->dropForeign('fk_0o7w16n');
        });
        Schema::table('personal_acciones', function (Blueprint $t) {
            $t->dropForeign('fk_15xnu8z');
            $t->dropForeign('fk_1faxsit');
            $t->dropForeign('fk_1n3s7lx');
        });
    }
};
