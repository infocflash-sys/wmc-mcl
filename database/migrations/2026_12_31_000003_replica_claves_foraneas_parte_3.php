<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 3).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('integ_workspace_sincronizacion_corridas', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1hv397e')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0zzmony')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1n0wfrr')->references('id')->on('usuarios');
        });
        Schema::table('mant_agente_estado', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_06my6l9')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1hz3sex')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_00td4s0')->references('id')->on('usuarios');
        });
        Schema::table('mant_almacen_reassign_bitacora', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_09jt4ug')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0m5suvg')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1sl84xx')->references('id')->on('usuarios');
        });
        Schema::table('mant_crosscheck_informes', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_11ebahu')->references('id')->on('integ_hoja_sincronizacion_configs');
            $t->foreign('estado_id', 'fk_0ilt8nq')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0g2o1zm')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0yws32z')->references('id')->on('usuarios');
        });
        Schema::table('mant_crosscheck_informes_no_facturacion', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1t1hdz4')->references('id')->on('mant_crosscheck_informes');
        });
        Schema::table('mant_crosscheck_informes_facturacion_no_factura', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_17weu3t')->references('id')->on('mant_crosscheck_informes');
        });
        Schema::table('mant_crosscheck_informes_vuelo_mismatches', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0i6ik6j')->references('id')->on('mant_crosscheck_informes');
            $t->foreign('invoiceid_id', 'fk_170no8l')->references('id')->on('fact_facturas');
        });
        Schema::table('mant_deletion_bitacora', function (Blueprint $t) {
            $t->foreign('por_id', 'fk_1h5aqc9')->references('id')->on('acceso_roles');
            $t->foreign('vuelo_id', 'fk_0yg9wnl')->references('id')->on('aereo_vuelos_firebase');
            $t->foreign('estado_id', 'fk_0aze2l8')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1iu2z2w')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0jaj5ch')->references('id')->on('usuarios');
        });
        Schema::table('mant_deletion_bitacora_cargos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1fwz6n6')->references('id')->on('mant_deletion_bitacora');
        });
        Schema::table('mant_deletion_bitacora_no_tocados_por_est_qm8zam', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1syn94k')->references('id')->on('mant_deletion_bitacora');
            $t->foreign('id_id', 'fk_0moqcu3')->references('id')->on('bodega_facturacion_cargos');
        });
        Schema::table('mant_metricas_diario', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0ytyyo7')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_103a5hf')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_09zb6ga')->references('id')->on('usuarios');
        });
        Schema::table('mant_metricas_diario_metricas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1sfmd8k')->references('id')->on('mant_metricas_diario');
        });
        Schema::table('mant_respaldo_documentos', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_0pvrfx8')->references('id')->on('integ_hoja_sincronizacion_configs');
            $t->foreign('tomado_por_id', 'fk_04con7y')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_03ltbs8')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0mmbg6k')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0yctvad')->references('id')->on('usuarios');
        });
        Schema::table('mant_respaldo_documentos_guias', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1ts89hw')->references('id')->on('mant_respaldo_documentos');
        });
        Schema::table('mant_respaldo_documentos_destinos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0fb8lwg')->references('id')->on('mant_respaldo_documentos');
        });
        Schema::table('mant_respaldo_express_linea', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1iv6x75')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1rj2f6d')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1p4ovgc')->references('id')->on('usuarios');
        });
        Schema::table('mant_uld_returns_correccion_bitacora', function (Blueprint $t) {
            $t->foreign('called_por_id', 'fk_0q3tcic')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_01znc31')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_18l4o2x')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0miipds')->references('id')->on('usuarios');
        });
        Schema::table('mant_uld_returns_correccion_bitacora_fren_1nmhwl', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_04bf4mx')->references('id')->on('mant_uld_returns_correccion_bitacora');
            $t->foreign('id_id', 'fk_1xfb3x2')->references('id')->on('uld_returns');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('integ_workspace_sincronizacion_corridas', function (Blueprint $t) {
            $t->dropForeign('fk_1hv397e');
            $t->dropForeign('fk_0zzmony');
            $t->dropForeign('fk_1n0wfrr');
        });
        Schema::table('mant_agente_estado', function (Blueprint $t) {
            $t->dropForeign('fk_06my6l9');
            $t->dropForeign('fk_1hz3sex');
            $t->dropForeign('fk_00td4s0');
        });
        Schema::table('mant_almacen_reassign_bitacora', function (Blueprint $t) {
            $t->dropForeign('fk_09jt4ug');
            $t->dropForeign('fk_0m5suvg');
            $t->dropForeign('fk_1sl84xx');
        });
        Schema::table('mant_crosscheck_informes', function (Blueprint $t) {
            $t->dropForeign('fk_11ebahu');
            $t->dropForeign('fk_0ilt8nq');
            $t->dropForeign('fk_0g2o1zm');
            $t->dropForeign('fk_0yws32z');
        });
        Schema::table('mant_crosscheck_informes_no_facturacion', function (Blueprint $t) {
            $t->dropForeign('fk_1t1hdz4');
        });
        Schema::table('mant_crosscheck_informes_facturacion_no_factura', function (Blueprint $t) {
            $t->dropForeign('fk_17weu3t');
        });
        Schema::table('mant_crosscheck_informes_vuelo_mismatches', function (Blueprint $t) {
            $t->dropForeign('fk_0i6ik6j');
            $t->dropForeign('fk_170no8l');
        });
        Schema::table('mant_deletion_bitacora', function (Blueprint $t) {
            $t->dropForeign('fk_1h5aqc9');
            $t->dropForeign('fk_0yg9wnl');
            $t->dropForeign('fk_0aze2l8');
            $t->dropForeign('fk_1iu2z2w');
            $t->dropForeign('fk_0jaj5ch');
        });
        Schema::table('mant_deletion_bitacora_cargos', function (Blueprint $t) {
            $t->dropForeign('fk_1fwz6n6');
        });
        Schema::table('mant_deletion_bitacora_no_tocados_por_est_qm8zam', function (Blueprint $t) {
            $t->dropForeign('fk_1syn94k');
            $t->dropForeign('fk_0moqcu3');
        });
        Schema::table('mant_metricas_diario', function (Blueprint $t) {
            $t->dropForeign('fk_0ytyyo7');
            $t->dropForeign('fk_103a5hf');
            $t->dropForeign('fk_09zb6ga');
        });
        Schema::table('mant_metricas_diario_metricas', function (Blueprint $t) {
            $t->dropForeign('fk_1sfmd8k');
        });
        Schema::table('mant_respaldo_documentos', function (Blueprint $t) {
            $t->dropForeign('fk_0pvrfx8');
            $t->dropForeign('fk_04con7y');
            $t->dropForeign('fk_03ltbs8');
            $t->dropForeign('fk_0mmbg6k');
            $t->dropForeign('fk_0yctvad');
        });
        Schema::table('mant_respaldo_documentos_guias', function (Blueprint $t) {
            $t->dropForeign('fk_1ts89hw');
        });
        Schema::table('mant_respaldo_documentos_destinos', function (Blueprint $t) {
            $t->dropForeign('fk_0fb8lwg');
        });
        Schema::table('mant_respaldo_express_linea', function (Blueprint $t) {
            $t->dropForeign('fk_1iv6x75');
            $t->dropForeign('fk_1rj2f6d');
            $t->dropForeign('fk_1p4ovgc');
        });
        Schema::table('mant_uld_returns_correccion_bitacora', function (Blueprint $t) {
            $t->dropForeign('fk_0q3tcic');
            $t->dropForeign('fk_01znc31');
            $t->dropForeign('fk_18l4o2x');
            $t->dropForeign('fk_0miipds');
        });
        Schema::table('mant_uld_returns_correccion_bitacora_fren_1nmhwl', function (Blueprint $t) {
            $t->dropForeign('fk_04bf4mx');
            $t->dropForeign('fk_1xfb3x2');
        });
    }
};
