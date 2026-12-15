<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 6).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('aereo_splits', function (Blueprint $t) {
            $t->foreign('actualizado_por_id', 'fk_11tqn0w')->references('id')->on('usuarios');
        });
        Schema::table('aereo_vuelos_firebase', function (Blueprint $t) {
            $t->foreign('registro_principal_id', 'fk_13mqcou')->references('id')->on('aereo_vuelos');
            $t->foreign('estado_id', 'fk_0f6pc9k')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0byl97g')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0hmknf9')->references('id')->on('usuarios');
        });
        Schema::table('aereo_vuelos_firebase_clientes', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1z0pj7m')->references('id')->on('aereo_vuelos_firebase');
            $t->foreign('id_id', 'fk_1qrgtjh')->references('id')->on('clientes_firebase');
        });
        Schema::table('aereo_vuelos_firebase_doc_do_tsa_archivos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_18q76to')->references('id')->on('aereo_vuelos_firebase');
        });
        Schema::table('aereo_vuelos_firebase_doc_manifesto_archivos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_02l4mgu')->references('id')->on('aereo_vuelos_firebase');
        });
        Schema::table('aereo_vuelos_firebase_doc_distribucion_archivos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1kk7bqr')->references('id')->on('aereo_vuelos_firebase');
        });
        Schema::table('aereo_vuelos_firebase_doc_import_awb_archivos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1fpnep4')->references('id')->on('aereo_vuelos_firebase');
        });
        Schema::table('aereo_vuelos_firebase_vuelo_editado_de', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0xgwrwf')->references('id')->on('aereo_vuelos_firebase');
        });
        Schema::table('clientes_firebase', function (Blueprint $t) {
            $t->foreign('registro_principal_id', 'fk_12eetpg')->references('id')->on('clientes');
            $t->foreign('estado_id', 'fk_0ugiu0y')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0hx3xqe')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0609mdr')->references('id')->on('usuarios');
        });
        Schema::table('clientes_firebase_contactos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0i9nitn')->references('id')->on('clientes_firebase');
        });
        Schema::table('uld_armado_ulds', function (Blueprint $t) {
            $t->foreign('av_fuente_vuelo_id', 'fk_1e941jf')->references('id')->on('av_vuelos');
            $t->foreign('estado_id', 'fk_1ew1sm0')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1820ivw')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_053li39')->references('id')->on('usuarios');
        });
        Schema::table('uld_armado_ulds_av_lineas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1hhzb21')->references('id')->on('uld_armado_ulds');
        });
        Schema::table('uld_kpi_posiciones', function (Blueprint $t) {
            $t->foreign('uld_id', 'fk_1wo8h99')->references('id')->on('uld_armado_ulds');
            $t->foreign('vuelo_id', 'fk_1v8uhet')->references('id')->on('aereo_vuelos_firebase');
            $t->foreign('cliente_id', 'fk_0r437q4')->references('id')->on('clientes_firebase');
            $t->foreign('estado_id', 'fk_05sn9ew')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0jsu2wc')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0zkqw4l')->references('id')->on('usuarios');
        });
        Schema::table('uld_kpi_posiciones_guias', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_17sf53o')->references('id')->on('uld_kpi_posiciones');
        });
        Schema::table('uld_manual_entries', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1dv1ui2')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_07nnje6')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_013y7tz')->references('id')->on('usuarios');
        });
        Schema::table('uld_return_documentos', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0lj1rsr')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_12ph3en')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0pxkjpy')->references('id')->on('usuarios');
        });
        Schema::table('uld_returns', function (Blueprint $t) {
            $t->foreign('declared_total_origen_por_id', 'fk_0ypspyw')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_0lztop0')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1256lds')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0lnm03t')->references('id')->on('usuarios');
        });
        Schema::table('uld_tipos', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_070izws')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1kuqh8o')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1xir6dd')->references('id')->on('usuarios');
        });
        Schema::table('screening_ajustes', function (Blueprint $t) {
            $t->foreign('lock_corrida_id', 'fk_0u9xb8f')->references('id')->on('screening_awb_screening_corridas');
            $t->foreign('ultimo_corrida_id', 'fk_1yo9o42')->references('id')->on('screening_awb_screening_corridas');
            $t->foreign('estado_id', 'fk_0u5tlib')->references('id')->on('estados');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('aereo_splits', function (Blueprint $t) {
            $t->dropForeign('fk_11tqn0w');
        });
        Schema::table('aereo_vuelos_firebase', function (Blueprint $t) {
            $t->dropForeign('fk_13mqcou');
            $t->dropForeign('fk_0f6pc9k');
            $t->dropForeign('fk_0byl97g');
            $t->dropForeign('fk_0hmknf9');
        });
        Schema::table('aereo_vuelos_firebase_clientes', function (Blueprint $t) {
            $t->dropForeign('fk_1z0pj7m');
            $t->dropForeign('fk_1qrgtjh');
        });
        Schema::table('aereo_vuelos_firebase_doc_do_tsa_archivos', function (Blueprint $t) {
            $t->dropForeign('fk_18q76to');
        });
        Schema::table('aereo_vuelos_firebase_doc_manifesto_archivos', function (Blueprint $t) {
            $t->dropForeign('fk_02l4mgu');
        });
        Schema::table('aereo_vuelos_firebase_doc_distribucion_archivos', function (Blueprint $t) {
            $t->dropForeign('fk_1kk7bqr');
        });
        Schema::table('aereo_vuelos_firebase_doc_import_awb_archivos', function (Blueprint $t) {
            $t->dropForeign('fk_1fpnep4');
        });
        Schema::table('aereo_vuelos_firebase_vuelo_editado_de', function (Blueprint $t) {
            $t->dropForeign('fk_0xgwrwf');
        });
        Schema::table('clientes_firebase', function (Blueprint $t) {
            $t->dropForeign('fk_12eetpg');
            $t->dropForeign('fk_0ugiu0y');
            $t->dropForeign('fk_0hx3xqe');
            $t->dropForeign('fk_0609mdr');
        });
        Schema::table('clientes_firebase_contactos', function (Blueprint $t) {
            $t->dropForeign('fk_0i9nitn');
        });
        Schema::table('uld_armado_ulds', function (Blueprint $t) {
            $t->dropForeign('fk_1e941jf');
            $t->dropForeign('fk_1ew1sm0');
            $t->dropForeign('fk_1820ivw');
            $t->dropForeign('fk_053li39');
        });
        Schema::table('uld_armado_ulds_av_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_1hhzb21');
        });
        Schema::table('uld_kpi_posiciones', function (Blueprint $t) {
            $t->dropForeign('fk_1wo8h99');
            $t->dropForeign('fk_1v8uhet');
            $t->dropForeign('fk_0r437q4');
            $t->dropForeign('fk_05sn9ew');
            $t->dropForeign('fk_0jsu2wc');
            $t->dropForeign('fk_0zkqw4l');
        });
        Schema::table('uld_kpi_posiciones_guias', function (Blueprint $t) {
            $t->dropForeign('fk_17sf53o');
        });
        Schema::table('uld_manual_entries', function (Blueprint $t) {
            $t->dropForeign('fk_1dv1ui2');
            $t->dropForeign('fk_07nnje6');
            $t->dropForeign('fk_013y7tz');
        });
        Schema::table('uld_return_documentos', function (Blueprint $t) {
            $t->dropForeign('fk_0lj1rsr');
            $t->dropForeign('fk_12ph3en');
            $t->dropForeign('fk_0pxkjpy');
        });
        Schema::table('uld_returns', function (Blueprint $t) {
            $t->dropForeign('fk_0ypspyw');
            $t->dropForeign('fk_0lztop0');
            $t->dropForeign('fk_1256lds');
            $t->dropForeign('fk_0lnm03t');
        });
        Schema::table('uld_tipos', function (Blueprint $t) {
            $t->dropForeign('fk_070izws');
            $t->dropForeign('fk_1kuqh8o');
            $t->dropForeign('fk_1xir6dd');
        });
        Schema::table('screening_ajustes', function (Blueprint $t) {
            $t->dropForeign('fk_0u9xb8f');
            $t->dropForeign('fk_1yo9o42');
            $t->dropForeign('fk_0u5tlib');
        });
    }
};
