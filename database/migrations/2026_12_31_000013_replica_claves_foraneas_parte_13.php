<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 13).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('transp_ts_envios', function (Blueprint $t) {
            $t->foreign('actualizado_por_id', 'fk_0cxq3dj')->references('id')->on('usuarios');
        });
        Schema::table('transp_ts_envios_correos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_03wgc6y')->references('id')->on('transp_ts_envios');
        });
        Schema::table('transp_ts_llegadas', function (Blueprint $t) {
            $t->foreign('por_id', 'fk_1wpj1cy')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_0of0nnr')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0rg3y0z')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0951zfu')->references('id')->on('usuarios');
        });
        Schema::table('transp_ts_publico', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1xu7kvw')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_04t9wzc')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0ctlq5t')->references('id')->on('usuarios');
        });
        Schema::table('fact_cargos', function (Blueprint $t) {
            $t->foreign('booking_id', 'fk_0kz0vne')->references('id')->on('aereo_bookings_firebase');
            $t->foreign('cliente_id', 'fk_0kvpuen')->references('id')->on('clientes_firebase');
            $t->foreign('tarifa_id', 'fk_0i2ivwa')->references('id')->on('fact_tarifa_tarifario');
            $t->foreign('factura_id', 'fk_060rtph')->references('id')->on('fact_facturas');
            $t->foreign('freight_tarifa_id', 'fk_1vyrvly')->references('id')->on('fact_freight_tarifas');
            $t->foreign('freight_excepcion_id', 'fk_0edt0un')->references('id')->on('fact_freight_tarifa_excepciones');
            $t->foreign('minimo_waived_por_id', 'fk_0vnemdz')->references('id')->on('acceso_roles');
            $t->foreign('tarifa_ajustado_por_id', 'fk_0roccck')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_11o90jf')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0gu5uv3')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0lro2qe')->references('id')->on('usuarios');
        });
        Schema::table('fact_cliente_notices', function (Blueprint $t) {
            $t->foreign('origen_actualizado_por_id', 'fk_0s9880g')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_0pfawai')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0yx35tq')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_19hibjr')->references('id')->on('usuarios');
        });
        Schema::table('fact_credito_notas', function (Blueprint $t) {
            $t->foreign('factura_id', 'fk_0eq3bro')->references('id')->on('fact_facturas');
            $t->foreign('estado_id', 'fk_0niq4h6')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1nfotwu')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_02vztev')->references('id')->on('usuarios');
        });
        Schema::table('fact_facturas', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_0yuyedd')->references('id')->on('clientes_firebase');
            $t->foreign('origen_creado_por_id', 'fk_1m4i1bq')->references('id')->on('acceso_roles');
            $t->foreign('facturacion_review_dismissed_por_id', 'fk_057hdzn')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_09ai5xx')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1uc2d01')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0o10k3c')->references('id')->on('usuarios');
        });
        Schema::table('fact_facturas_facturacion_review_details', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1d4bu1x')->references('id')->on('fact_facturas');
        });
        Schema::table('fact_facturas_redondeo_flete', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_05nmajh')->references('id')->on('fact_facturas');
            $t->foreign('tarifa_manual_por_id', 'fk_16d09s1')->references('id')->on('acceso_roles');
        });
        Schema::table('fact_freight_tarifa_excepciones', function (Blueprint $t) {
            $t->foreign('tarifa_id', 'fk_1i0u6ul')->references('id')->on('fact_freight_tarifas');
            $t->foreign('cliente_id', 'fk_17eaa3c')->references('id')->on('clientes_firebase');
            $t->foreign('estado_id', 'fk_00fuxpo')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_07bi488')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_008ic4h')->references('id')->on('usuarios');
        });
        Schema::table('fact_freight_tarifa_historial', function (Blueprint $t) {
            $t->foreign('excepcion_id', 'fk_1hpjkjx')->references('id')->on('fact_freight_tarifa_excepciones');
            $t->foreign('cliente_id', 'fk_1jl47f5')->references('id')->on('clientes_firebase');
            $t->foreign('por_id', 'fk_1nvch9c')->references('id')->on('acceso_roles');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('transp_ts_envios', function (Blueprint $t) {
            $t->dropForeign('fk_0cxq3dj');
        });
        Schema::table('transp_ts_envios_correos', function (Blueprint $t) {
            $t->dropForeign('fk_03wgc6y');
        });
        Schema::table('transp_ts_llegadas', function (Blueprint $t) {
            $t->dropForeign('fk_1wpj1cy');
            $t->dropForeign('fk_0of0nnr');
            $t->dropForeign('fk_0rg3y0z');
            $t->dropForeign('fk_0951zfu');
        });
        Schema::table('transp_ts_publico', function (Blueprint $t) {
            $t->dropForeign('fk_1xu7kvw');
            $t->dropForeign('fk_04t9wzc');
            $t->dropForeign('fk_0ctlq5t');
        });
        Schema::table('fact_cargos', function (Blueprint $t) {
            $t->dropForeign('fk_0kz0vne');
            $t->dropForeign('fk_0kvpuen');
            $t->dropForeign('fk_0i2ivwa');
            $t->dropForeign('fk_060rtph');
            $t->dropForeign('fk_1vyrvly');
            $t->dropForeign('fk_0edt0un');
            $t->dropForeign('fk_0vnemdz');
            $t->dropForeign('fk_0roccck');
            $t->dropForeign('fk_11o90jf');
            $t->dropForeign('fk_0gu5uv3');
            $t->dropForeign('fk_0lro2qe');
        });
        Schema::table('fact_cliente_notices', function (Blueprint $t) {
            $t->dropForeign('fk_0s9880g');
            $t->dropForeign('fk_0pfawai');
            $t->dropForeign('fk_0yx35tq');
            $t->dropForeign('fk_19hibjr');
        });
        Schema::table('fact_credito_notas', function (Blueprint $t) {
            $t->dropForeign('fk_0eq3bro');
            $t->dropForeign('fk_0niq4h6');
            $t->dropForeign('fk_1nfotwu');
            $t->dropForeign('fk_02vztev');
        });
        Schema::table('fact_facturas', function (Blueprint $t) {
            $t->dropForeign('fk_0yuyedd');
            $t->dropForeign('fk_1m4i1bq');
            $t->dropForeign('fk_057hdzn');
            $t->dropForeign('fk_09ai5xx');
            $t->dropForeign('fk_1uc2d01');
            $t->dropForeign('fk_0o10k3c');
        });
        Schema::table('fact_facturas_facturacion_review_details', function (Blueprint $t) {
            $t->dropForeign('fk_1d4bu1x');
        });
        Schema::table('fact_facturas_redondeo_flete', function (Blueprint $t) {
            $t->dropForeign('fk_05nmajh');
            $t->dropForeign('fk_16d09s1');
        });
        Schema::table('fact_freight_tarifa_excepciones', function (Blueprint $t) {
            $t->dropForeign('fk_1i0u6ul');
            $t->dropForeign('fk_17eaa3c');
            $t->dropForeign('fk_00fuxpo');
            $t->dropForeign('fk_07bi488');
            $t->dropForeign('fk_008ic4h');
        });
        Schema::table('fact_freight_tarifa_historial', function (Blueprint $t) {
            $t->dropForeign('fk_1hpjkjx');
            $t->dropForeign('fk_1jl47f5');
            $t->dropForeign('fk_1nvch9c');
        });
    }
};
