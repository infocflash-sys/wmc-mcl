<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 4).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('mant_uld_returns_correccion_bitacora_detalle', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_19ppe09')->references('id')->on('mant_uld_returns_correccion_bitacora');
            $t->foreign('id_id', 'fk_1kbymiu')->references('id')->on('uld_returns');
        });
        Schema::table('mant_uld_returns_subido_en_bitacora', function (Blueprint $t) {
            $t->foreign('called_por_id', 'fk_040s8sn')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_1yyeozi')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_15zs37e')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0ikspkj')->references('id')->on('usuarios');
        });
        Schema::table('mant_uld_returns_subido_en_bitacora_fecha_11ca6p', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_183b7nd')->references('id')->on('mant_uld_returns_subido_en_bitacora');
            $t->foreign('id_id', 'fk_0vyb97a')->references('id')->on('uld_returns');
        });
        Schema::table('aereo_awb_almacen_notas', function (Blueprint $t) {
            $t->foreign('forzado_por_id', 'fk_1sjsqc7')->references('id')->on('acceso_roles');
            $t->foreign('awb_id', 'fk_0tcio9m')->references('id')->on('aereo_awb_almacen_notas');
            $t->foreign('estado_id', 'fk_0i1wxba')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1cor2ea')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_184gg4r')->references('id')->on('usuarios');
        });
        Schema::table('aereo_awb_almacen_notas_historial', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_12rjpl8')->references('id')->on('aereo_awb_almacen_notas');
            $t->foreign('por_id', 'fk_08n3fmr')->references('id')->on('acceso_roles');
        });
        Schema::table('aereo_awb_entrega_estado', function (Blueprint $t) {
            $t->foreign('awb_id', 'fk_0nlrss2')->references('id')->on('aereo_awb_entrega_estado');
            $t->foreign('estado_id', 'fk_1ncqo3y')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1u0jekq')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_04qdrsz')->references('id')->on('usuarios');
        });
        Schema::table('aereo_awb_entrega_estado_historial', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1vf138k')->references('id')->on('aereo_awb_entrega_estado');
        });
        Schema::table('aereo_bookings_firebase', function (Blueprint $t) {
            $t->foreign('registro_principal_id', 'fk_0t6dn0y')->references('id')->on('aereo_bookings');
            $t->foreign('cliente_id', 'fk_192jn9c')->references('id')->on('clientes_firebase');
            $t->foreign('released_por_id', 'fk_171e60z')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_1dasras')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0uwh5o0')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1bikvzt')->references('id')->on('usuarios');
        });
        Schema::table('aereo_bookings_firebase_change_bitacora', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_05yipfd')->references('id')->on('aereo_bookings_firebase');
        });
        Schema::table('aereo_bookings_firebase_cut_pallets', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1731z0v')->references('id')->on('aereo_bookings_firebase');
        });
        Schema::table('aereo_bookings_firebase_auditoria_bitacora', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0l33ow7')->references('id')->on('aereo_bookings_firebase');
        });
        Schema::table('aereo_bultos_firebase', function (Blueprint $t) {
            $t->foreign('registro_principal_id', 'fk_0hmzamz')->references('id')->on('aereo_bultos');
            $t->foreign('uld_id', 'fk_0i438iw')->references('id')->on('uld_armado_ulds');
            $t->foreign('awb_corregida_por_id', 'fk_0rtvyjy')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_076fhtp')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1xf8nw9')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_08kce8g')->references('id')->on('usuarios');
        });
        Schema::table('aereo_destinos', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_17xvysh')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0ugvx0l')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1x9e9ak')->references('id')->on('usuarios');
        });
        Schema::table('aereo_embarcadores_consignatarios', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0ixybed')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0scexip')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_01eh97c')->references('id')->on('usuarios');
        });
        Schema::table('aereo_holds_firebase', function (Blueprint $t) {
            $t->foreign('registro_principal_id', 'fk_0nwarzo')->references('id')->on('aereo_holds');
            $t->foreign('cliente_id', 'fk_110d412')->references('id')->on('clientes_firebase');
            $t->foreign('instruction_por_id', 'fk_15mx3zk')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_09ekedu')->references('id')->on('estados');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('mant_uld_returns_correccion_bitacora_detalle', function (Blueprint $t) {
            $t->dropForeign('fk_19ppe09');
            $t->dropForeign('fk_1kbymiu');
        });
        Schema::table('mant_uld_returns_subido_en_bitacora', function (Blueprint $t) {
            $t->dropForeign('fk_040s8sn');
            $t->dropForeign('fk_1yyeozi');
            $t->dropForeign('fk_15zs37e');
            $t->dropForeign('fk_0ikspkj');
        });
        Schema::table('mant_uld_returns_subido_en_bitacora_fecha_11ca6p', function (Blueprint $t) {
            $t->dropForeign('fk_183b7nd');
            $t->dropForeign('fk_0vyb97a');
        });
        Schema::table('aereo_awb_almacen_notas', function (Blueprint $t) {
            $t->dropForeign('fk_1sjsqc7');
            $t->dropForeign('fk_0tcio9m');
            $t->dropForeign('fk_0i1wxba');
            $t->dropForeign('fk_1cor2ea');
            $t->dropForeign('fk_184gg4r');
        });
        Schema::table('aereo_awb_almacen_notas_historial', function (Blueprint $t) {
            $t->dropForeign('fk_12rjpl8');
            $t->dropForeign('fk_08n3fmr');
        });
        Schema::table('aereo_awb_entrega_estado', function (Blueprint $t) {
            $t->dropForeign('fk_0nlrss2');
            $t->dropForeign('fk_1ncqo3y');
            $t->dropForeign('fk_1u0jekq');
            $t->dropForeign('fk_04qdrsz');
        });
        Schema::table('aereo_awb_entrega_estado_historial', function (Blueprint $t) {
            $t->dropForeign('fk_1vf138k');
        });
        Schema::table('aereo_bookings_firebase', function (Blueprint $t) {
            $t->dropForeign('fk_0t6dn0y');
            $t->dropForeign('fk_192jn9c');
            $t->dropForeign('fk_171e60z');
            $t->dropForeign('fk_1dasras');
            $t->dropForeign('fk_0uwh5o0');
            $t->dropForeign('fk_1bikvzt');
        });
        Schema::table('aereo_bookings_firebase_change_bitacora', function (Blueprint $t) {
            $t->dropForeign('fk_05yipfd');
        });
        Schema::table('aereo_bookings_firebase_cut_pallets', function (Blueprint $t) {
            $t->dropForeign('fk_1731z0v');
        });
        Schema::table('aereo_bookings_firebase_auditoria_bitacora', function (Blueprint $t) {
            $t->dropForeign('fk_0l33ow7');
        });
        Schema::table('aereo_bultos_firebase', function (Blueprint $t) {
            $t->dropForeign('fk_0hmzamz');
            $t->dropForeign('fk_0i438iw');
            $t->dropForeign('fk_0rtvyjy');
            $t->dropForeign('fk_076fhtp');
            $t->dropForeign('fk_1xf8nw9');
            $t->dropForeign('fk_08kce8g');
        });
        Schema::table('aereo_destinos', function (Blueprint $t) {
            $t->dropForeign('fk_17xvysh');
            $t->dropForeign('fk_0ugvx0l');
            $t->dropForeign('fk_1x9e9ak');
        });
        Schema::table('aereo_embarcadores_consignatarios', function (Blueprint $t) {
            $t->dropForeign('fk_0ixybed');
            $t->dropForeign('fk_0scexip');
            $t->dropForeign('fk_01eh97c');
        });
        Schema::table('aereo_holds_firebase', function (Blueprint $t) {
            $t->dropForeign('fk_0nwarzo');
            $t->dropForeign('fk_110d412');
            $t->dropForeign('fk_15mx3zk');
            $t->dropForeign('fk_09ekedu');
        });
    }
};
