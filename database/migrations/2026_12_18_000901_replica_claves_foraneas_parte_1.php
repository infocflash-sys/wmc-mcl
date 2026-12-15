<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 1).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('acceso_api_auditoria_bitacora', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_0iy52tp')->references('id')->on('integ_hoja_sincronizacion_configs');
            $t->foreign('booking_id', 'fk_0ssjkew')->references('id')->on('aereo_bookings_firebase');
            $t->foreign('vuelo_id', 'fk_1121ik4')->references('id')->on('aereo_vuelos_firebase');
            $t->foreign('proveedor_id', 'fk_1slkvsj')->references('id')->on('transp_proveedores_vendors');
            $t->foreign('estado_id', 'fk_00j666x')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_03g7q1p')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0jrjuno')->references('id')->on('usuarios');
        });
        Schema::table('acceso_config', function (Blueprint $t) {
            $t->foreign('origen_actualizado_por_id', 'fk_0k3e2go')->references('id')->on('acceso_roles');
            $t->foreign('impersonar_id', 'fk_15t2ahk')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_1ee8g9e')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1s2tdg6')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0wqfmcf')->references('id')->on('usuarios');
        });
        Schema::table('acceso_config_mcl_cc_recipients', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_12rmwgd')->references('id')->on('acceso_config');
        });
        Schema::table('acceso_config_interno_recipients', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1q6ruol')->references('id')->on('acceso_config');
        });
        Schema::table('acceso_mcl_usuario_actions', function (Blueprint $t) {
            $t->foreign('solicitado_por_id', 'fk_0ggdko6')->references('id')->on('acceso_usuario_roles');
            $t->foreign('estado_id', 'fk_0ydnnm9')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_10ohlp1')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0qxaq9o')->references('id')->on('usuarios');
        });
        Schema::table('acceso_roles', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_053lmlb')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1bwi0uz')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_08egzqq')->references('id')->on('usuarios');
        });
        Schema::table('acceso_usuario_roles', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0crmbnq')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1xb4i2q')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1ohkaa3')->references('id')->on('usuarios');
        });
        Schema::table('integ_airfreight_iac_config', function (Blueprint $t) {
            $t->foreign('origen_actualizado_por_id', 'fk_06f30ar')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_11vopgp')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0b0x9t9')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_09jh2tg')->references('id')->on('usuarios');
        });
        Schema::table('integ_airfreight_iac_config_aerolinea_accounts', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_12w7tfr')->references('id')->on('integ_airfreight_iac_config');
        });
        Schema::table('integ_airfreight_iac_config_authorized_reps', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0apehgw')->references('id')->on('integ_airfreight_iac_config');
        });
        Schema::table('integ_hoja_sincronizacion_alertas', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_1dtpfvs')->references('id')->on('integ_hoja_sincronizacion_configs');
            $t->foreign('estado_id', 'fk_0tz8gt8')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_17zn3x4')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1oiktw1')->references('id')->on('usuarios');
        });
        Schema::table('integ_hoja_sincronizacion_alertas_diffs', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_07ey3vb')->references('id')->on('integ_hoja_sincronizacion_alertas');
        });
        Schema::table('integ_hoja_sincronizacion_configs', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_139upn1')->references('id')->on('integ_hoja_sincronizacion_configs');
            $t->foreign('estado_id', 'fk_1139ee1')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1a4g8nx')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1tsi9pw')->references('id')->on('usuarios');
        });
        Schema::table('integ_hoja_sincronizacion_corridas', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_17quu87')->references('id')->on('integ_hoja_sincronizacion_configs');
            $t->foreign('estado_id', 'fk_13e0c9f')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0p4p17b')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1bla9ku')->references('id')->on('usuarios');
        });
        Schema::table('integ_hoja_sincronizacion_corridas_escrituras', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_19umivd')->references('id')->on('integ_hoja_sincronizacion_corridas');
        });
        Schema::table('integ_hoja_sincronizacion_corridas_tab_col_maps', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0i11b7i')->references('id')->on('integ_hoja_sincronizacion_corridas');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('acceso_api_auditoria_bitacora', function (Blueprint $t) {
            $t->dropForeign('fk_0iy52tp');
            $t->dropForeign('fk_0ssjkew');
            $t->dropForeign('fk_1121ik4');
            $t->dropForeign('fk_1slkvsj');
            $t->dropForeign('fk_00j666x');
            $t->dropForeign('fk_03g7q1p');
            $t->dropForeign('fk_0jrjuno');
        });
        Schema::table('acceso_config', function (Blueprint $t) {
            $t->dropForeign('fk_0k3e2go');
            $t->dropForeign('fk_15t2ahk');
            $t->dropForeign('fk_1ee8g9e');
            $t->dropForeign('fk_1s2tdg6');
            $t->dropForeign('fk_0wqfmcf');
        });
        Schema::table('acceso_config_mcl_cc_recipients', function (Blueprint $t) {
            $t->dropForeign('fk_12rmwgd');
        });
        Schema::table('acceso_config_interno_recipients', function (Blueprint $t) {
            $t->dropForeign('fk_1q6ruol');
        });
        Schema::table('acceso_mcl_usuario_actions', function (Blueprint $t) {
            $t->dropForeign('fk_0ggdko6');
            $t->dropForeign('fk_0ydnnm9');
            $t->dropForeign('fk_10ohlp1');
            $t->dropForeign('fk_0qxaq9o');
        });
        Schema::table('acceso_roles', function (Blueprint $t) {
            $t->dropForeign('fk_053lmlb');
            $t->dropForeign('fk_1bwi0uz');
            $t->dropForeign('fk_08egzqq');
        });
        Schema::table('acceso_usuario_roles', function (Blueprint $t) {
            $t->dropForeign('fk_0crmbnq');
            $t->dropForeign('fk_1xb4i2q');
            $t->dropForeign('fk_1ohkaa3');
        });
        Schema::table('integ_airfreight_iac_config', function (Blueprint $t) {
            $t->dropForeign('fk_06f30ar');
            $t->dropForeign('fk_11vopgp');
            $t->dropForeign('fk_0b0x9t9');
            $t->dropForeign('fk_09jh2tg');
        });
        Schema::table('integ_airfreight_iac_config_aerolinea_accounts', function (Blueprint $t) {
            $t->dropForeign('fk_12w7tfr');
        });
        Schema::table('integ_airfreight_iac_config_authorized_reps', function (Blueprint $t) {
            $t->dropForeign('fk_0apehgw');
        });
        Schema::table('integ_hoja_sincronizacion_alertas', function (Blueprint $t) {
            $t->dropForeign('fk_1dtpfvs');
            $t->dropForeign('fk_0tz8gt8');
            $t->dropForeign('fk_17zn3x4');
            $t->dropForeign('fk_1oiktw1');
        });
        Schema::table('integ_hoja_sincronizacion_alertas_diffs', function (Blueprint $t) {
            $t->dropForeign('fk_07ey3vb');
        });
        Schema::table('integ_hoja_sincronizacion_configs', function (Blueprint $t) {
            $t->dropForeign('fk_139upn1');
            $t->dropForeign('fk_1139ee1');
            $t->dropForeign('fk_1a4g8nx');
            $t->dropForeign('fk_1tsi9pw');
        });
        Schema::table('integ_hoja_sincronizacion_corridas', function (Blueprint $t) {
            $t->dropForeign('fk_17quu87');
            $t->dropForeign('fk_13e0c9f');
            $t->dropForeign('fk_0p4p17b');
            $t->dropForeign('fk_1bla9ku');
        });
        Schema::table('integ_hoja_sincronizacion_corridas_escrituras', function (Blueprint $t) {
            $t->dropForeign('fk_19umivd');
        });
        Schema::table('integ_hoja_sincronizacion_corridas_tab_col_maps', function (Blueprint $t) {
            $t->dropForeign('fk_0i11b7i');
        });
    }
};
