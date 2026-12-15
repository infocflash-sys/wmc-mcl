<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 9).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('screening_k9_facturas', function (Blueprint $t) {
            $t->foreign('espera_correccion_por_id', 'fk_074pg0g')->references('id')->on('acceso_roles');
            $t->foreign('revisada_por_id', 'fk_1r6vom9')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_0m19fqc')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0j8glnk')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1pbmvc9')->references('id')->on('usuarios');
        });
        Schema::table('screening_k9_facturas_lineas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0xeybxp')->references('id')->on('screening_k9_facturas');
        });
        Schema::table('av_almacen_recibos', function (Blueprint $t) {
            $t->foreign('subido_por_id', 'fk_0o7lddq')->references('id')->on('acceso_roles');
            $t->foreign('confirmed_por_id', 'fk_1mqc2iz')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_1ru6fsy')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0k2pa4m')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0yg3zwv')->references('id')->on('usuarios');
        });
        Schema::table('av_almacen_recibos_lineas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_07phhaj')->references('id')->on('av_almacen_recibos');
        });
        Schema::table('av_armado_ulds', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1xnb3g2')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1mbsj1y')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1njfef3')->references('id')->on('usuarios');
        });
        Schema::table('av_awb_bitacoras', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0mst632')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0h333m2')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1u87p8j')->references('id')->on('usuarios');
        });
        Schema::table('av_config', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0m268wt')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_049ki8p')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0kgqtgw')->references('id')->on('usuarios');
        });
        Schema::table('av_config_features', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_14062q7')->references('id')->on('av_config');
        });
        Schema::table('av_entrega_ordenes', function (Blueprint $t) {
            $t->foreign('seguimiento_id', 'fk_046bprn')->references('id')->on('transp_entrega_seguimiento');
            $t->foreign('estado_id', 'fk_11yqf2a')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_094pg3q')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0hjtg0f')->references('id')->on('usuarios');
        });
        Schema::table('av_facturacion_clientes', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_12dcd6i')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_08fi0vy')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_07rzqk7')->references('id')->on('usuarios');
        });
        Schema::table('av_facturacion_config', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_13dk6rj')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1w1fi63')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1mvd72q')->references('id')->on('usuarios');
        });
        Schema::table('av_facturacion_config_contactos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_049374m')->references('id')->on('av_facturacion_config');
        });
        Schema::table('av_facturacion_config_brackets', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1y7x0lt')->references('id')->on('av_facturacion_config');
        });
        Schema::table('av_facturas', function (Blueprint $t) {
            $t->foreign('vuelo_id', 'fk_00u9hnj')->references('id')->on('av_vuelos');
            $t->foreign('estado_id', 'fk_0918zma')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_09f0kt2')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1ytxnfj')->references('id')->on('usuarios');
        });
        Schema::table('av_facturas_lineas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_04u5ndn')->references('id')->on('av_facturas');
        });
        Schema::table('av_facturas_vuelos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0ehhvg1')->references('id')->on('av_facturas');
        });
        Schema::table('av_facturas_manual_cargos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1waylc9')->references('id')->on('av_facturas');
        });
        Schema::table('av_manifiesto_checks', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0nn0djo')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0csun0w')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0h33n4p')->references('id')->on('usuarios');
        });
        Schema::table('av_manifiesto_checks_flagged_keywords', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_053xvzy')->references('id')->on('av_manifiesto_checks');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('screening_k9_facturas', function (Blueprint $t) {
            $t->dropForeign('fk_074pg0g');
            $t->dropForeign('fk_1r6vom9');
            $t->dropForeign('fk_0m19fqc');
            $t->dropForeign('fk_0j8glnk');
            $t->dropForeign('fk_1pbmvc9');
        });
        Schema::table('screening_k9_facturas_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_0xeybxp');
        });
        Schema::table('av_almacen_recibos', function (Blueprint $t) {
            $t->dropForeign('fk_0o7lddq');
            $t->dropForeign('fk_1mqc2iz');
            $t->dropForeign('fk_1ru6fsy');
            $t->dropForeign('fk_0k2pa4m');
            $t->dropForeign('fk_0yg3zwv');
        });
        Schema::table('av_almacen_recibos_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_07phhaj');
        });
        Schema::table('av_armado_ulds', function (Blueprint $t) {
            $t->dropForeign('fk_1xnb3g2');
            $t->dropForeign('fk_1mbsj1y');
            $t->dropForeign('fk_1njfef3');
        });
        Schema::table('av_awb_bitacoras', function (Blueprint $t) {
            $t->dropForeign('fk_0mst632');
            $t->dropForeign('fk_0h333m2');
            $t->dropForeign('fk_1u87p8j');
        });
        Schema::table('av_config', function (Blueprint $t) {
            $t->dropForeign('fk_0m268wt');
            $t->dropForeign('fk_049ki8p');
            $t->dropForeign('fk_0kgqtgw');
        });
        Schema::table('av_config_features', function (Blueprint $t) {
            $t->dropForeign('fk_14062q7');
        });
        Schema::table('av_entrega_ordenes', function (Blueprint $t) {
            $t->dropForeign('fk_046bprn');
            $t->dropForeign('fk_11yqf2a');
            $t->dropForeign('fk_094pg3q');
            $t->dropForeign('fk_0hjtg0f');
        });
        Schema::table('av_facturacion_clientes', function (Blueprint $t) {
            $t->dropForeign('fk_12dcd6i');
            $t->dropForeign('fk_08fi0vy');
            $t->dropForeign('fk_07rzqk7');
        });
        Schema::table('av_facturacion_config', function (Blueprint $t) {
            $t->dropForeign('fk_13dk6rj');
            $t->dropForeign('fk_1w1fi63');
            $t->dropForeign('fk_1mvd72q');
        });
        Schema::table('av_facturacion_config_contactos', function (Blueprint $t) {
            $t->dropForeign('fk_049374m');
        });
        Schema::table('av_facturacion_config_brackets', function (Blueprint $t) {
            $t->dropForeign('fk_1y7x0lt');
        });
        Schema::table('av_facturas', function (Blueprint $t) {
            $t->dropForeign('fk_00u9hnj');
            $t->dropForeign('fk_0918zma');
            $t->dropForeign('fk_09f0kt2');
            $t->dropForeign('fk_1ytxnfj');
        });
        Schema::table('av_facturas_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_04u5ndn');
        });
        Schema::table('av_facturas_vuelos', function (Blueprint $t) {
            $t->dropForeign('fk_0ehhvg1');
        });
        Schema::table('av_facturas_manual_cargos', function (Blueprint $t) {
            $t->dropForeign('fk_1waylc9');
        });
        Schema::table('av_manifiesto_checks', function (Blueprint $t) {
            $t->dropForeign('fk_0nn0djo');
            $t->dropForeign('fk_0csun0w');
            $t->dropForeign('fk_0h33n4p');
        });
        Schema::table('av_manifiesto_checks_flagged_keywords', function (Blueprint $t) {
            $t->dropForeign('fk_053xvzy');
        });
    }
};
