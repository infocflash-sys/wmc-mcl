<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 14).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('fact_freight_tarifa_historial', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1jq75fp')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0uydx4x')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_13t5j3c')->references('id')->on('usuarios');
        });
        Schema::table('fact_freight_tarifa_historial_cambios', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0wsy2ko')->references('id')->on('fact_freight_tarifa_historial');
        });
        Schema::table('fact_freight_tarifas', function (Blueprint $t) {
            $t->foreign('origen_creado_por_id', 'fk_1agea0l')->references('id')->on('acceso_roles');
            $t->foreign('origen_actualizado_por_id', 'fk_0hz4fvg')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_0yh82ba')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_01iaak2')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1lmwrej')->references('id')->on('usuarios');
        });
        Schema::table('fact_profiles', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_055zpek')->references('id')->on('integ_hoja_sincronizacion_configs');
            $t->foreign('estado_id', 'fk_15q05ig')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0w6rfe4')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_16a2yzp')->references('id')->on('usuarios');
        });
        Schema::table('fact_profiles_automatico_cargos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1v9wr2z')->references('id')->on('fact_profiles');
        });
        Schema::table('fact_tarifa_cierre', function (Blueprint $t) {
            $t->foreign('vuelo_id', 'fk_1knihup')->references('id')->on('aereo_vuelos_firebase');
            $t->foreign('cliente_id', 'fk_1u7ypeg')->references('id')->on('clientes_firebase');
            $t->foreign('por_id', 'fk_0or50yx')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_0icnxkc')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1hzee08')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0a53vc1')->references('id')->on('usuarios');
        });
        Schema::table('fact_tarifa_cliente_excepciones', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_1bctuiv')->references('id')->on('clientes_firebase');
            $t->foreign('estado_id', 'fk_13wj4r7')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0x049hz')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1qv5jy6')->references('id')->on('usuarios');
        });
        Schema::table('fact_tarifa_tarifario', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_00d1i0r')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1b0dzi7')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1h0xu1i')->references('id')->on('usuarios');
        });
        Schema::table('almacen_almacenaje_alerta_corridas', function (Blueprint $t) {
            $t->foreign('requested_por_correo_id', 'fk_1857x1d')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_0e4tlg2')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_09ywyxi')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1imzdcv')->references('id')->on('usuarios');
        });
        Schema::table('almacen_almacenaje_alertas', function (Blueprint $t) {
            $t->foreign('wr_id', 'fk_0z4con4')->references('id')->on('almacen_inventory_documentos');
            $t->foreign('cliente_id', 'fk_0g4f7g9')->references('id')->on('almacen_cliente_facturacion_config');
            $t->foreign('estado_id', 'fk_1ttglwt')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0sfdqsp')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0iaiqyo')->references('id')->on('usuarios');
        });
        Schema::table('almacen_cliente_facturacion_config', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0p1eizm')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_08llali')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_19pokkv')->references('id')->on('usuarios');
        });
        Schema::table('almacen_cliente_facturacion_tarifas', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_0ddnwsm')->references('id')->on('almacen_cliente_facturacion_config');
            $t->foreign('tarifa_id', 'fk_0k4ogxf')->references('id')->on('almacen_tarifa_tarifario');
            $t->foreign('estado_id', 'fk_04s7qnm')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_12n3fg6')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1ivmd6n')->references('id')->on('usuarios');
        });
        Schema::table('almacen_clientes', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1qntyw6')->references('id')->on('estados');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('fact_freight_tarifa_historial', function (Blueprint $t) {
            $t->dropForeign('fk_1jq75fp');
            $t->dropForeign('fk_0uydx4x');
            $t->dropForeign('fk_13t5j3c');
        });
        Schema::table('fact_freight_tarifa_historial_cambios', function (Blueprint $t) {
            $t->dropForeign('fk_0wsy2ko');
        });
        Schema::table('fact_freight_tarifas', function (Blueprint $t) {
            $t->dropForeign('fk_1agea0l');
            $t->dropForeign('fk_0hz4fvg');
            $t->dropForeign('fk_0yh82ba');
            $t->dropForeign('fk_01iaak2');
            $t->dropForeign('fk_1lmwrej');
        });
        Schema::table('fact_profiles', function (Blueprint $t) {
            $t->dropForeign('fk_055zpek');
            $t->dropForeign('fk_15q05ig');
            $t->dropForeign('fk_0w6rfe4');
            $t->dropForeign('fk_16a2yzp');
        });
        Schema::table('fact_profiles_automatico_cargos', function (Blueprint $t) {
            $t->dropForeign('fk_1v9wr2z');
        });
        Schema::table('fact_tarifa_cierre', function (Blueprint $t) {
            $t->dropForeign('fk_1knihup');
            $t->dropForeign('fk_1u7ypeg');
            $t->dropForeign('fk_0or50yx');
            $t->dropForeign('fk_0icnxkc');
            $t->dropForeign('fk_1hzee08');
            $t->dropForeign('fk_0a53vc1');
        });
        Schema::table('fact_tarifa_cliente_excepciones', function (Blueprint $t) {
            $t->dropForeign('fk_1bctuiv');
            $t->dropForeign('fk_13wj4r7');
            $t->dropForeign('fk_0x049hz');
            $t->dropForeign('fk_1qv5jy6');
        });
        Schema::table('fact_tarifa_tarifario', function (Blueprint $t) {
            $t->dropForeign('fk_00d1i0r');
            $t->dropForeign('fk_1b0dzi7');
            $t->dropForeign('fk_1h0xu1i');
        });
        Schema::table('almacen_almacenaje_alerta_corridas', function (Blueprint $t) {
            $t->dropForeign('fk_1857x1d');
            $t->dropForeign('fk_0e4tlg2');
            $t->dropForeign('fk_09ywyxi');
            $t->dropForeign('fk_1imzdcv');
        });
        Schema::table('almacen_almacenaje_alertas', function (Blueprint $t) {
            $t->dropForeign('fk_0z4con4');
            $t->dropForeign('fk_0g4f7g9');
            $t->dropForeign('fk_1ttglwt');
            $t->dropForeign('fk_0sfdqsp');
            $t->dropForeign('fk_0iaiqyo');
        });
        Schema::table('almacen_cliente_facturacion_config', function (Blueprint $t) {
            $t->dropForeign('fk_0p1eizm');
            $t->dropForeign('fk_08llali');
            $t->dropForeign('fk_19pokkv');
        });
        Schema::table('almacen_cliente_facturacion_tarifas', function (Blueprint $t) {
            $t->dropForeign('fk_0ddnwsm');
            $t->dropForeign('fk_0k4ogxf');
            $t->dropForeign('fk_04s7qnm');
            $t->dropForeign('fk_12n3fg6');
            $t->dropForeign('fk_1ivmd6n');
        });
        Schema::table('almacen_clientes', function (Blueprint $t) {
            $t->dropForeign('fk_1qntyw6');
        });
    }
};
