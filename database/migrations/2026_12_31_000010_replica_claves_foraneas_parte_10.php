<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 10).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('av_manifiesto_checks_flagged_keywords', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_053xvzy')->references('id')->on('av_manifiesto_checks');
        });
        Schema::table('av_manual_cargos', function (Blueprint $t) {
            $t->foreign('vuelo_id', 'fk_0ypcxec')->references('id')->on('av_vuelos');
            $t->foreign('origen_creado_por_id', 'fk_19grhp6')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_0752r5l')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_16tckql')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1au8eqc')->references('id')->on('usuarios');
        });
        Schema::table('av_mercancia_peligrosa_dictionary', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0umvcwa')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_06sk9vy')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0qq3s3r')->references('id')->on('usuarios');
        });
        Schema::table('av_mercancia_peligrosa_dictionary_keywords', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1u3k4wl')->references('id')->on('av_mercancia_peligrosa_dictionary');
        });
        Schema::table('av_pallet_tags', function (Blueprint $t) {
            $t->foreign('vuelo_id', 'fk_065h0qs')->references('id')->on('av_vuelos');
            $t->foreign('duplicate_of_id', 'fk_1tj6w00')->references('id')->on('av_pallet_tags');
            $t->foreign('estado_id', 'fk_1vshuy1')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1wlkyjx')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1x4leh0')->references('id')->on('usuarios');
        });
        Schema::table('av_pallet_tags_lineas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0l2a4dc')->references('id')->on('av_pallet_tags');
        });
        Schema::table('av_physical_piezas', function (Blueprint $t) {
            $t->foreign('wr_id', 'fk_0pbs6h0')->references('id')->on('av_almacen_recibos');
            $t->foreign('uld_id', 'fk_1m26458')->references('id')->on('av_armado_ulds');
            $t->foreign('estado_id', 'fk_10b1xpl')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0yyzbal')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_00jt4zo')->references('id')->on('usuarios');
        });
        Schema::table('av_tampa_cargo_factura_lineas', function (Blueprint $t) {
            $t->foreign('factura_id', 'fk_09pfokt')->references('id')->on('av_tampa_cargo_facturas');
            $t->foreign('estado_id', 'fk_1y29g4z')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1mpb9mf')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_15kpl26')->references('id')->on('usuarios');
        });
        Schema::table('av_tampa_cargo_facturas', function (Blueprint $t) {
            $t->foreign('origen_creado_por_id', 'fk_19f6680')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_0f0hrz7')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0rndd2f')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_11yiswe')->references('id')->on('usuarios');
        });
        Schema::table('av_vuelo_awbs', function (Blueprint $t) {
            $t->foreign('vuelo_id', 'fk_04m4c6f')->references('id')->on('av_vuelos');
            $t->foreign('av_sincronizacion_fuente_id', 'fk_1l0wcg1')->references('id')->on('kpi_meta');
            $t->foreign('scr_corregido_por_id', 'fk_0u84dj5')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_1otrf6y')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0n187am')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1n82plz')->references('id')->on('usuarios');
        });
        Schema::table('av_vuelo_awbs_scr_certificados', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_10vjr9a')->references('id')->on('av_vuelo_awbs');
            $t->foreign('id_id', 'fk_1pgnptd')->references('id')->on('screening_awb_screenings');
        });
        Schema::table('av_vuelo_awbs_doc_extra_archivos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_14s2zcm')->references('id')->on('av_vuelo_awbs');
        });
        Schema::table('av_vuelos', function (Blueprint $t) {
            $t->foreign('av_sincronizacion_fuente_id', 'fk_0nlbqcq')->references('id')->on('kpi_meta');
            $t->foreign('armado_por_id', 'fk_1jwkmbz')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_139uu9t')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0yr90g5')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1dqzi0c')->references('id')->on('usuarios');
        });
        Schema::table('av_vuelos_notas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0homes3')->references('id')->on('av_vuelos');
        });
        Schema::table('transp_chofer_cola', function (Blueprint $t) {
            $t->foreign('proveedor_id', 'fk_1xi5nt7')->references('id')->on('transp_proveedores_vendors');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('av_manifiesto_checks_flagged_keywords', function (Blueprint $t) {
            $t->dropForeign('fk_053xvzy');
        });
        Schema::table('av_manual_cargos', function (Blueprint $t) {
            $t->dropForeign('fk_0ypcxec');
            $t->dropForeign('fk_19grhp6');
            $t->dropForeign('fk_0752r5l');
            $t->dropForeign('fk_16tckql');
            $t->dropForeign('fk_1au8eqc');
        });
        Schema::table('av_mercancia_peligrosa_dictionary', function (Blueprint $t) {
            $t->dropForeign('fk_0umvcwa');
            $t->dropForeign('fk_06sk9vy');
            $t->dropForeign('fk_0qq3s3r');
        });
        Schema::table('av_mercancia_peligrosa_dictionary_keywords', function (Blueprint $t) {
            $t->dropForeign('fk_1u3k4wl');
        });
        Schema::table('av_pallet_tags', function (Blueprint $t) {
            $t->dropForeign('fk_065h0qs');
            $t->dropForeign('fk_1tj6w00');
            $t->dropForeign('fk_1vshuy1');
            $t->dropForeign('fk_1wlkyjx');
            $t->dropForeign('fk_1x4leh0');
        });
        Schema::table('av_pallet_tags_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_0l2a4dc');
        });
        Schema::table('av_physical_piezas', function (Blueprint $t) {
            $t->dropForeign('fk_0pbs6h0');
            $t->dropForeign('fk_1m26458');
            $t->dropForeign('fk_10b1xpl');
            $t->dropForeign('fk_0yyzbal');
            $t->dropForeign('fk_00jt4zo');
        });
        Schema::table('av_tampa_cargo_factura_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_09pfokt');
            $t->dropForeign('fk_1y29g4z');
            $t->dropForeign('fk_1mpb9mf');
            $t->dropForeign('fk_15kpl26');
        });
        Schema::table('av_tampa_cargo_facturas', function (Blueprint $t) {
            $t->dropForeign('fk_19f6680');
            $t->dropForeign('fk_0f0hrz7');
            $t->dropForeign('fk_0rndd2f');
            $t->dropForeign('fk_11yiswe');
        });
        Schema::table('av_vuelo_awbs', function (Blueprint $t) {
            $t->dropForeign('fk_04m4c6f');
            $t->dropForeign('fk_1l0wcg1');
            $t->dropForeign('fk_0u84dj5');
            $t->dropForeign('fk_1otrf6y');
            $t->dropForeign('fk_0n187am');
            $t->dropForeign('fk_1n82plz');
        });
        Schema::table('av_vuelo_awbs_scr_certificados', function (Blueprint $t) {
            $t->dropForeign('fk_10vjr9a');
            $t->dropForeign('fk_1pgnptd');
        });
        Schema::table('av_vuelo_awbs_doc_extra_archivos', function (Blueprint $t) {
            $t->dropForeign('fk_14s2zcm');
        });
        Schema::table('av_vuelos', function (Blueprint $t) {
            $t->dropForeign('fk_0nlbqcq');
            $t->dropForeign('fk_1jwkmbz');
            $t->dropForeign('fk_139uu9t');
            $t->dropForeign('fk_0yr90g5');
            $t->dropForeign('fk_1dqzi0c');
        });
        Schema::table('av_vuelos_notas', function (Blueprint $t) {
            $t->dropForeign('fk_0homes3');
        });
        Schema::table('transp_chofer_cola', function (Blueprint $t) {
            $t->dropForeign('fk_1xi5nt7');
        });
    }
};
