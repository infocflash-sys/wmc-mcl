<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 20).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('personal_pallets_correcciones', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_13avurt')->references('id')->on('personal_pallets');
            $t->foreign('por_uid_id', 'fk_1spx7dt')->references('id')->on('acceso_usuario_roles');
        });
        Schema::table('personal_pendientes', function (Blueprint $t) {
            $t->foreign('jefe_id', 'fk_1bjpzhf')->references('id')->on('acceso_usuario_roles');
            $t->foreign('entrada_id', 'fk_1l055hi')->references('id')->on('personal_fichajes');
            $t->foreign('salida_id', 'fk_02yaucd')->references('id')->on('personal_fichajes');
            $t->foreign('resuelto_por_uid_id', 'fk_1bobfqx')->references('id')->on('acceso_usuario_roles');
            $t->foreign('estado_id', 'fk_02qo0av')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_01rlxvn')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_12x00ru')->references('id')->on('usuarios');
        });
        Schema::table('personal_productividad_semanas', function (Blueprint $t) {
            $t->foreign('liquidada_por_uid_id', 'fk_19vrcp4')->references('id')->on('acceso_usuario_roles');
            $t->foreign('estado_id', 'fk_16jg2al')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_145suvt')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0hpzycw')->references('id')->on('usuarios');
        });
        Schema::table('personal_productividad_semanas_filas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0s2iee1')->references('id')->on('personal_productividad_semanas');
        });
        Schema::table('personal_productividad_semanas_emisiones', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0jfc0hw')->references('id')->on('personal_productividad_semanas');
            $t->foreign('por_uid_id', 'fk_07j2zvw')->references('id')->on('acceso_usuario_roles');
        });
        Schema::table('personal_quincenas', function (Blueprint $t) {
            $t->foreign('liquidada_por_uid_id', 'fk_0w9tk9g')->references('id')->on('acceso_usuario_roles');
            $t->foreign('estado_id', 'fk_19t5lxd')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1xduww5')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0164k8c')->references('id')->on('usuarios');
        });
        Schema::table('personal_quincenas_filas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1rm15ad')->references('id')->on('personal_quincenas');
        });
        Schema::table('personal_quincenas_emisiones', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1xwweoo')->references('id')->on('personal_quincenas');
            $t->foreign('por_uid_id', 'fk_1u3emsw')->references('id')->on('acceso_usuario_roles');
        });
        Schema::table('otros_sub_lineas', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0plfryq')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_13rdrva')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1jy7ba7')->references('id')->on('usuarios');
        });
        Schema::table('otros_sub_sku_lineas', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_075rx40')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0nhog10')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0xv8mct')->references('id')->on('usuarios');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('personal_pallets_correcciones', function (Blueprint $t) {
            $t->dropForeign('fk_13avurt');
            $t->dropForeign('fk_1spx7dt');
        });
        Schema::table('personal_pendientes', function (Blueprint $t) {
            $t->dropForeign('fk_1bjpzhf');
            $t->dropForeign('fk_1l055hi');
            $t->dropForeign('fk_02yaucd');
            $t->dropForeign('fk_1bobfqx');
            $t->dropForeign('fk_02qo0av');
            $t->dropForeign('fk_01rlxvn');
            $t->dropForeign('fk_12x00ru');
        });
        Schema::table('personal_productividad_semanas', function (Blueprint $t) {
            $t->dropForeign('fk_19vrcp4');
            $t->dropForeign('fk_16jg2al');
            $t->dropForeign('fk_145suvt');
            $t->dropForeign('fk_0hpzycw');
        });
        Schema::table('personal_productividad_semanas_filas', function (Blueprint $t) {
            $t->dropForeign('fk_0s2iee1');
        });
        Schema::table('personal_productividad_semanas_emisiones', function (Blueprint $t) {
            $t->dropForeign('fk_0jfc0hw');
            $t->dropForeign('fk_07j2zvw');
        });
        Schema::table('personal_quincenas', function (Blueprint $t) {
            $t->dropForeign('fk_0w9tk9g');
            $t->dropForeign('fk_19t5lxd');
            $t->dropForeign('fk_1xduww5');
            $t->dropForeign('fk_0164k8c');
        });
        Schema::table('personal_quincenas_filas', function (Blueprint $t) {
            $t->dropForeign('fk_1rm15ad');
        });
        Schema::table('personal_quincenas_emisiones', function (Blueprint $t) {
            $t->dropForeign('fk_1xwweoo');
            $t->dropForeign('fk_1u3emsw');
        });
        Schema::table('otros_sub_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_0plfryq');
            $t->dropForeign('fk_13rdrva');
            $t->dropForeign('fk_1jy7ba7');
        });
        Schema::table('otros_sub_sku_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_075rx40');
            $t->dropForeign('fk_0nhog10');
            $t->dropForeign('fk_0xv8mct');
        });
    }
};
