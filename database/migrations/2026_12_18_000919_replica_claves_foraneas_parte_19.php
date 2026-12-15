<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 19).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('personal_acciones', function (Blueprint $t) {
            $t->foreign('actualizado_por_id', 'fk_1wx40dm')->references('id')->on('usuarios');
        });
        Schema::table('personal_aparatos', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0rf62dv')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1h8j5jr')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_02osk1q')->references('id')->on('usuarios');
        });
        Schema::table('personal_bitacora', function (Blueprint $t) {
            $t->foreign('fichaje_id', 'fk_1moh3uj')->references('id')->on('personal_fichajes');
            $t->foreign('uld_id', 'fk_0fr4qwc')->references('id')->on('personal_pallet_valor');
            $t->foreign('pallet_id', 'fk_1j6a48h')->references('id')->on('personal_pallet_valor');
            $t->foreign('reuso_de_id', 'fk_1r3yigh')->references('id')->on('personal_pallet_valor');
            $t->foreign('pendiente_id', 'fk_1o6pe8t')->references('id')->on('personal_fichajes');
            $t->foreign('estado_id', 'fk_1inyou1')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0k07hod')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_15b21qs')->references('id')->on('usuarios');
        });
        Schema::table('personal_config', function (Blueprint $t) {
            $t->foreign('origen_actualizado_por_id', 'fk_07cbt3s')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_08z97jm')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0017kqe')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0myqirj')->references('id')->on('usuarios');
        });
        Schema::table('personal_config_categorias', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_123f3w5')->references('id')->on('personal_config');
        });
        Schema::table('personal_config_tipos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1opzhsm')->references('id')->on('personal_config');
        });
        Schema::table('personal_config_posiciones', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0c6micf')->references('id')->on('personal_config');
        });
        Schema::table('personal_fichajes', function (Blueprint $t) {
            $t->foreign('jefe_id', 'fk_0cz06px')->references('id')->on('acceso_usuario_roles');
            $t->foreign('aparato_id', 'fk_1urwvgx')->references('id')->on('personal_aparatos');
            $t->foreign('pendiente_id', 'fk_0hw84ed')->references('id')->on('personal_fichajes');
            $t->foreign('estado_id', 'fk_03bpau9')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0r5doh1')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1gez2oc')->references('id')->on('usuarios');
        });
        Schema::table('personal_fichajes_correcciones', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1iy53z7')->references('id')->on('personal_fichajes');
            $t->foreign('por_uid_id', 'fk_0etc0cr')->references('id')->on('acceso_usuario_roles');
        });
        Schema::table('personal_intentos', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0fafq20')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0wyum3w')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_150a0v9')->references('id')->on('usuarios');
        });
        Schema::table('personal_pallet_valor', function (Blueprint $t) {
            $t->foreign('uld_id', 'fk_1aqi6r8')->references('id')->on('personal_pallet_valor');
            $t->foreign('jefe_id', 'fk_0owf4at')->references('id')->on('acceso_usuario_roles');
            $t->foreign('estado_id', 'fk_1thx481')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_075taqt')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1xsym6k')->references('id')->on('usuarios');
        });
        Schema::table('personal_pallets', function (Blueprint $t) {
            $t->foreign('uld_id', 'fk_0hwas2m')->references('id')->on('personal_pallet_valor');
            $t->foreign('reuso_de_id', 'fk_12jocxv')->references('id')->on('personal_pallet_valor');
            $t->foreign('jefe_id', 'fk_1m5y4fj')->references('id')->on('acceso_usuario_roles');
            $t->foreign('estado_id', 'fk_1fv7157')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1xtujf3')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1oe4ns6')->references('id')->on('usuarios');
        });
        Schema::table('personal_pallets_correcciones', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_13avurt')->references('id')->on('personal_pallets');
            $t->foreign('por_uid_id', 'fk_1spx7dt')->references('id')->on('acceso_usuario_roles');
        });
        Schema::table('personal_pendientes', function (Blueprint $t) {
            $t->foreign('jefe_id', 'fk_1bjpzhf')->references('id')->on('acceso_usuario_roles');
            $t->foreign('entrada_id', 'fk_1l055hi')->references('id')->on('personal_fichajes');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('personal_acciones', function (Blueprint $t) {
            $t->dropForeign('fk_1wx40dm');
        });
        Schema::table('personal_aparatos', function (Blueprint $t) {
            $t->dropForeign('fk_0rf62dv');
            $t->dropForeign('fk_1h8j5jr');
            $t->dropForeign('fk_02osk1q');
        });
        Schema::table('personal_bitacora', function (Blueprint $t) {
            $t->dropForeign('fk_1moh3uj');
            $t->dropForeign('fk_0fr4qwc');
            $t->dropForeign('fk_1j6a48h');
            $t->dropForeign('fk_1r3yigh');
            $t->dropForeign('fk_1o6pe8t');
            $t->dropForeign('fk_1inyou1');
            $t->dropForeign('fk_0k07hod');
            $t->dropForeign('fk_15b21qs');
        });
        Schema::table('personal_config', function (Blueprint $t) {
            $t->dropForeign('fk_07cbt3s');
            $t->dropForeign('fk_08z97jm');
            $t->dropForeign('fk_0017kqe');
            $t->dropForeign('fk_0myqirj');
        });
        Schema::table('personal_config_categorias', function (Blueprint $t) {
            $t->dropForeign('fk_123f3w5');
        });
        Schema::table('personal_config_tipos', function (Blueprint $t) {
            $t->dropForeign('fk_1opzhsm');
        });
        Schema::table('personal_config_posiciones', function (Blueprint $t) {
            $t->dropForeign('fk_0c6micf');
        });
        Schema::table('personal_fichajes', function (Blueprint $t) {
            $t->dropForeign('fk_0cz06px');
            $t->dropForeign('fk_1urwvgx');
            $t->dropForeign('fk_0hw84ed');
            $t->dropForeign('fk_03bpau9');
            $t->dropForeign('fk_0r5doh1');
            $t->dropForeign('fk_1gez2oc');
        });
        Schema::table('personal_fichajes_correcciones', function (Blueprint $t) {
            $t->dropForeign('fk_1iy53z7');
            $t->dropForeign('fk_0etc0cr');
        });
        Schema::table('personal_intentos', function (Blueprint $t) {
            $t->dropForeign('fk_0fafq20');
            $t->dropForeign('fk_0wyum3w');
            $t->dropForeign('fk_150a0v9');
        });
        Schema::table('personal_pallet_valor', function (Blueprint $t) {
            $t->dropForeign('fk_1aqi6r8');
            $t->dropForeign('fk_0owf4at');
            $t->dropForeign('fk_1thx481');
            $t->dropForeign('fk_075taqt');
            $t->dropForeign('fk_1xsym6k');
        });
        Schema::table('personal_pallets', function (Blueprint $t) {
            $t->dropForeign('fk_0hwas2m');
            $t->dropForeign('fk_12jocxv');
            $t->dropForeign('fk_1m5y4fj');
            $t->dropForeign('fk_1fv7157');
            $t->dropForeign('fk_1xtujf3');
            $t->dropForeign('fk_1oe4ns6');
        });
        Schema::table('personal_pallets_correcciones', function (Blueprint $t) {
            $t->dropForeign('fk_13avurt');
            $t->dropForeign('fk_1spx7dt');
        });
        Schema::table('personal_pendientes', function (Blueprint $t) {
            $t->dropForeign('fk_1bjpzhf');
            $t->dropForeign('fk_1l055hi');
        });
    }
};
