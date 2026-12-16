<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 11).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('av_vuelos', function (Blueprint $t) {
            $t->foreign('actualizado_por_id', 'fk_1dqzi0c')->references('id')->on('usuarios');
        });
        Schema::table('av_vuelos_notas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0homes3')->references('id')->on('av_vuelos');
        });
        Schema::table('transp_chofer_cola', function (Blueprint $t) {
            $t->foreign('proveedor_id', 'fk_1xi5nt7')->references('id')->on('transp_proveedores_vendors');
            $t->foreign('estado_id', 'fk_0gg02ch')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0z9dnmt')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1abc0i4')->references('id')->on('usuarios');
        });
        Schema::table('transp_config', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1722o4g')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1snunok')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_139mtbh')->references('id')->on('usuarios');
        });
        Schema::table('transp_entrega_ordenes', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1t7ny73')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0yk9e6z')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_16jbhyq')->references('id')->on('usuarios');
        });
        Schema::table('transp_entrega_ordenes_awb_entries', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1fwucnn')->references('id')->on('transp_entrega_ordenes');
            $t->foreign('booking_id', 'fk_1vhs9i0')->references('id')->on('aereo_bookings_firebase');
            $t->foreign('cliente_id', 'fk_1lndrwt')->references('id')->on('clientes_firebase');
        });
        Schema::table('transp_entrega_seguimiento', function (Blueprint $t) {
            $t->foreign('proveedor_id', 'fk_0p01cbs')->references('id')->on('transp_proveedores_vendors');
            $t->foreign('estado_id', 'fk_108oule')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_12oacdi')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0164uen')->references('id')->on('usuarios');
        });
        Schema::table('transp_facturas', function (Blueprint $t) {
            $t->foreign('subida_por_id', 'fk_0qwkrj1')->references('id')->on('acceso_roles');
            $t->foreign('duplicada_de_id', 'fk_1cqbxa2')->references('id')->on('transp_facturas');
            $t->foreign('espera_correccion_por_id', 'fk_08t01dn')->references('id')->on('acceso_roles');
            $t->foreign('revisada_por_id', 'fk_0wa73u2')->references('id')->on('acceso_roles');
            $t->foreign('fecha_corregida_por_id', 'fk_1w9grup')->references('id')->on('acceso_roles');
            $t->foreign('aplica_a_id', 'fk_1qucxsf')->references('id')->on('transp_facturas');
            $t->foreign('reemplaza_a_id', 'fk_0f2oecg')->references('id')->on('transp_facturas');
            $t->foreign('reemplazada_por_id', 'fk_0ht0f8p')->references('id')->on('transp_facturas');
            $t->foreign('estado_id', 'fk_1ldnasv')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0srl90r')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_00xyhmq')->references('id')->on('usuarios');
        });
        Schema::table('transp_facturas_lineas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1gg1qxy')->references('id')->on('transp_facturas');
        });
        Schema::table('transp_hechos_entrega', function (Blueprint $t) {
            $t->foreign('id_id', 'fk_1ekua2s')->references('id')->on('transp_hechos_entrega');
            $t->foreign('do_numero_id', 'fk_0yn3e7n')->references('id')->on('transp_hechos_entrega');
            $t->foreign('tarifa_id', 'fk_1krousg')->references('id')->on('transp_tarifas');
            $t->foreign('estado_id', 'fk_06k27z5')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1tepzol')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_12oxe30')->references('id')->on('usuarios');
        });
        Schema::table('transp_hechos_recogida', function (Blueprint $t) {
            $t->foreign('id_id', 'fk_1q426t6')->references('id')->on('aereo_recepciones_firebase');
            $t->foreign('tarifa_id', 'fk_118en6m')->references('id')->on('transp_tarifas');
            $t->foreign('estado_id', 'fk_1ux5exr')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1b3jg9n')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1s37noy')->references('id')->on('usuarios');
        });
        Schema::table('transp_horarios', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_18nopo9')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1bw24u5')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_17ae8wk')->references('id')->on('usuarios');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('av_vuelos', function (Blueprint $t) {
            $t->dropForeign('fk_1dqzi0c');
        });
        Schema::table('av_vuelos_notas', function (Blueprint $t) {
            $t->dropForeign('fk_0homes3');
        });
        Schema::table('transp_chofer_cola', function (Blueprint $t) {
            $t->dropForeign('fk_1xi5nt7');
            $t->dropForeign('fk_0gg02ch');
            $t->dropForeign('fk_0z9dnmt');
            $t->dropForeign('fk_1abc0i4');
        });
        Schema::table('transp_config', function (Blueprint $t) {
            $t->dropForeign('fk_1722o4g');
            $t->dropForeign('fk_1snunok');
            $t->dropForeign('fk_139mtbh');
        });
        Schema::table('transp_entrega_ordenes', function (Blueprint $t) {
            $t->dropForeign('fk_1t7ny73');
            $t->dropForeign('fk_0yk9e6z');
            $t->dropForeign('fk_16jbhyq');
        });
        Schema::table('transp_entrega_ordenes_awb_entries', function (Blueprint $t) {
            $t->dropForeign('fk_1fwucnn');
            $t->dropForeign('fk_1vhs9i0');
            $t->dropForeign('fk_1lndrwt');
        });
        Schema::table('transp_entrega_seguimiento', function (Blueprint $t) {
            $t->dropForeign('fk_0p01cbs');
            $t->dropForeign('fk_108oule');
            $t->dropForeign('fk_12oacdi');
            $t->dropForeign('fk_0164uen');
        });
        Schema::table('transp_facturas', function (Blueprint $t) {
            $t->dropForeign('fk_0qwkrj1');
            $t->dropForeign('fk_1cqbxa2');
            $t->dropForeign('fk_08t01dn');
            $t->dropForeign('fk_0wa73u2');
            $t->dropForeign('fk_1w9grup');
            $t->dropForeign('fk_1qucxsf');
            $t->dropForeign('fk_0f2oecg');
            $t->dropForeign('fk_0ht0f8p');
            $t->dropForeign('fk_1ldnasv');
            $t->dropForeign('fk_0srl90r');
            $t->dropForeign('fk_00xyhmq');
        });
        Schema::table('transp_facturas_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_1gg1qxy');
        });
        Schema::table('transp_hechos_entrega', function (Blueprint $t) {
            $t->dropForeign('fk_1ekua2s');
            $t->dropForeign('fk_0yn3e7n');
            $t->dropForeign('fk_1krousg');
            $t->dropForeign('fk_06k27z5');
            $t->dropForeign('fk_1tepzol');
            $t->dropForeign('fk_12oxe30');
        });
        Schema::table('transp_hechos_recogida', function (Blueprint $t) {
            $t->dropForeign('fk_1q426t6');
            $t->dropForeign('fk_118en6m');
            $t->dropForeign('fk_1ux5exr');
            $t->dropForeign('fk_1b3jg9n');
            $t->dropForeign('fk_1s37noy');
        });
        Schema::table('transp_horarios', function (Blueprint $t) {
            $t->dropForeign('fk_18nopo9');
            $t->dropForeign('fk_1bw24u5');
            $t->dropForeign('fk_17ae8wk');
        });
    }
};
