<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 12).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('transp_kpi_dia', function (Blueprint $t) {
            $t->foreign('actualizado_por_id', 'fk_13vy8me')->references('id')->on('usuarios');
        });
        Schema::table('transp_meta', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0v7gtdj')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0ih2r03')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1e348ey')->references('id')->on('usuarios');
        });
        Schema::table('transp_pedidos', function (Blueprint $t) {
            $t->foreign('por_id', 'fk_160538v')->references('id')->on('acceso_roles');
            $t->foreign('resultado_por_id', 'fk_0p6iv1v')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_1dt70iy')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1piffse')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0cupkyv')->references('id')->on('usuarios');
        });
        Schema::table('transp_proveedor_handling_exclusiones', function (Blueprint $t) {
            $t->foreign('origen_creado_por_id', 'fk_0kjsnji')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_1u1w1ot')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_07qd4qx')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_03azijk')->references('id')->on('usuarios');
        });
        Schema::table('transp_proveedor_usuarios', function (Blueprint $t) {
            $t->foreign('uid_id', 'fk_08dz7v6')->references('id')->on('acceso_usuario_roles');
            $t->foreign('proveedor_id', 'fk_0d4ezfs')->references('id')->on('transp_proveedores_vendors');
            $t->foreign('estado_id', 'fk_0u6yxeq')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_01s29k6')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0zts9wv')->references('id')->on('usuarios');
        });
        Schema::table('transp_proveedores', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0x78wla')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1pw4l6i')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_15w3nn7')->references('id')->on('usuarios');
        });
        Schema::table('transp_proveedores_vendors', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_09lyr12')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1uwmno2')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1vzg6zf')->references('id')->on('usuarios');
        });
        Schema::table('transp_tarifas', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_09r2igg')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0vmb7as')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_01vpgot')->references('id')->on('usuarios');
        });
        Schema::table('transp_ts_config', function (Blueprint $t) {
            $t->foreign('origen_actualizado_por_id', 'fk_1rskrua')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_0xdy8yg')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_133y0kc')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0jhe9ed')->references('id')->on('usuarios');
        });
        Schema::table('transp_ts_dias', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0m5irpp')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1od7ts9')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1hu040w')->references('id')->on('usuarios');
        });
        Schema::table('transp_ts_dias_camiones', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_14d40mh')->references('id')->on('transp_ts_dias');
        });
        Schema::table('transp_ts_dias_plan', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_179i1aj')->references('id')->on('transp_ts_dias');
        });
        Schema::table('transp_ts_dias_ultimo_enviado', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1pwq3tr')->references('id')->on('transp_ts_dias');
        });
        Schema::table('transp_ts_dias_llegadas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0ai36rx')->references('id')->on('transp_ts_dias');
            $t->foreign('por_id', 'fk_1796qua')->references('id')->on('acceso_roles');
            $t->foreign('anulada_por_id', 'fk_0oedqrz')->references('id')->on('acceso_roles');
        });
        Schema::table('transp_ts_dias_cambios_enviados', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0t2vf76')->references('id')->on('transp_ts_dias');
            $t->foreign('por_id', 'fk_1rvwy8t')->references('id')->on('acceso_roles');
            $t->foreign('envio_id', 'fk_0fxbruz')->references('id')->on('transp_ts_envios');
        });
        Schema::table('transp_ts_envios', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0tm0gbe')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1n1hqqm')->references('id')->on('usuarios');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('transp_kpi_dia', function (Blueprint $t) {
            $t->dropForeign('fk_13vy8me');
        });
        Schema::table('transp_meta', function (Blueprint $t) {
            $t->dropForeign('fk_0v7gtdj');
            $t->dropForeign('fk_0ih2r03');
            $t->dropForeign('fk_1e348ey');
        });
        Schema::table('transp_pedidos', function (Blueprint $t) {
            $t->dropForeign('fk_160538v');
            $t->dropForeign('fk_0p6iv1v');
            $t->dropForeign('fk_1dt70iy');
            $t->dropForeign('fk_1piffse');
            $t->dropForeign('fk_0cupkyv');
        });
        Schema::table('transp_proveedor_handling_exclusiones', function (Blueprint $t) {
            $t->dropForeign('fk_0kjsnji');
            $t->dropForeign('fk_1u1w1ot');
            $t->dropForeign('fk_07qd4qx');
            $t->dropForeign('fk_03azijk');
        });
        Schema::table('transp_proveedor_usuarios', function (Blueprint $t) {
            $t->dropForeign('fk_08dz7v6');
            $t->dropForeign('fk_0d4ezfs');
            $t->dropForeign('fk_0u6yxeq');
            $t->dropForeign('fk_01s29k6');
            $t->dropForeign('fk_0zts9wv');
        });
        Schema::table('transp_proveedores', function (Blueprint $t) {
            $t->dropForeign('fk_0x78wla');
            $t->dropForeign('fk_1pw4l6i');
            $t->dropForeign('fk_15w3nn7');
        });
        Schema::table('transp_proveedores_vendors', function (Blueprint $t) {
            $t->dropForeign('fk_09lyr12');
            $t->dropForeign('fk_1uwmno2');
            $t->dropForeign('fk_1vzg6zf');
        });
        Schema::table('transp_tarifas', function (Blueprint $t) {
            $t->dropForeign('fk_09r2igg');
            $t->dropForeign('fk_0vmb7as');
            $t->dropForeign('fk_01vpgot');
        });
        Schema::table('transp_ts_config', function (Blueprint $t) {
            $t->dropForeign('fk_1rskrua');
            $t->dropForeign('fk_0xdy8yg');
            $t->dropForeign('fk_133y0kc');
            $t->dropForeign('fk_0jhe9ed');
        });
        Schema::table('transp_ts_dias', function (Blueprint $t) {
            $t->dropForeign('fk_0m5irpp');
            $t->dropForeign('fk_1od7ts9');
            $t->dropForeign('fk_1hu040w');
        });
        Schema::table('transp_ts_dias_camiones', function (Blueprint $t) {
            $t->dropForeign('fk_14d40mh');
        });
        Schema::table('transp_ts_dias_plan', function (Blueprint $t) {
            $t->dropForeign('fk_179i1aj');
        });
        Schema::table('transp_ts_dias_ultimo_enviado', function (Blueprint $t) {
            $t->dropForeign('fk_1pwq3tr');
        });
        Schema::table('transp_ts_dias_llegadas', function (Blueprint $t) {
            $t->dropForeign('fk_0ai36rx');
            $t->dropForeign('fk_1796qua');
            $t->dropForeign('fk_0oedqrz');
        });
        Schema::table('transp_ts_dias_cambios_enviados', function (Blueprint $t) {
            $t->dropForeign('fk_0t2vf76');
            $t->dropForeign('fk_1rvwy8t');
            $t->dropForeign('fk_0fxbruz');
        });
        Schema::table('transp_ts_envios', function (Blueprint $t) {
            $t->dropForeign('fk_0tm0gbe');
            $t->dropForeign('fk_1n1hqqm');
        });
    }
};
