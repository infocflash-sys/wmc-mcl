<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 8).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('screening_awb_screenings', function (Blueprint $t) {
            $t->foreign('actualizado_por_id', 'fk_0pqg9px')->references('id')->on('usuarios');
        });
        Schema::table('screening_awb_screenings_certificado_pdfs', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0m8egbg')->references('id')->on('screening_awb_screenings');
        });
        Schema::table('screening_certificados', function (Blueprint $t) {
            $t->foreign('vuelo_id', 'fk_08ubin1')->references('id')->on('av_vuelos');
            $t->foreign('estado_id', 'fk_031jhqo')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_04xzgno')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_032ysm5')->references('id')->on('usuarios');
        });
        Schema::table('screening_certificados_uld_lineas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_13ta1uj')->references('id')->on('screening_certificados');
        });
        Schema::table('screening_correos', function (Blueprint $t) {
            $t->foreign('gmail_mensaje_id', 'fk_0kqjti3')->references('id')->on('screening_correos');
            $t->foreign('corrida_id', 'fk_08mas6p')->references('id')->on('screening_awb_screening_corridas');
            $t->foreign('estado_id', 'fk_1era2d5')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_09yozgd')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0wch3pw')->references('id')->on('usuarios');
        });
        Schema::table('screening_correos_certificado_pdfs', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0masrfh')->references('id')->on('screening_correos');
        });
        Schema::table('screening_disparadores', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1agdwqn')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0caqqnv')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_10uguhe')->references('id')->on('usuarios');
        });
        Schema::table('screening_dryrun', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0ubv416')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_15yur1q')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_03w8l2f')->references('id')->on('usuarios');
        });
        Schema::table('screening_dryrun_diag', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_13dijp0')->references('id')->on('screening_dryrun');
        });
        Schema::table('screening_dryrun_escrituras', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0lxd034')->references('id')->on('screening_dryrun');
        });
        Schema::table('screening_events', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1tb0fgz')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0i495ef')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1x68mgu')->references('id')->on('usuarios');
        });
        Schema::table('screening_k9_config', function (Blueprint $t) {
            $t->foreign('origen_actualizado_por_id', 'fk_0fuk329')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_0drymqz')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1ejk65r')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0u4urk6')->references('id')->on('usuarios');
        });
        Schema::table('screening_k9_config_historial_tarifas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_034gft0')->references('id')->on('screening_k9_config');
        });
        Schema::table('screening_k9_config_preset', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0uordjv')->references('id')->on('screening_k9_config');
        });
        Schema::table('screening_k9_dias', function (Blueprint $t) {
            $t->foreign('envio_envio_id', 'fk_0drrj9l')->references('id')->on('screening_k9_envios');
            $t->foreign('estado_id', 'fk_0r1bzy6')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0jhasca')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0idjt0z')->references('id')->on('usuarios');
        });
        Schema::table('screening_k9_dias_bloques', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1qw9ul4')->references('id')->on('screening_k9_dias');
        });
        Schema::table('screening_k9_dias_plan', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1ec3vqw')->references('id')->on('screening_k9_dias');
        });
        Schema::table('screening_k9_dias_ultimo_enviado', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1wx6j1o')->references('id')->on('screening_k9_dias');
        });
        Schema::table('screening_k9_dias_ultimo_enviado_bloques', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1gtl9sw')->references('id')->on('screening_k9_dias');
        });
        Schema::table('screening_k9_dias_cambios_enviados', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0ah7dmp')->references('id')->on('screening_k9_dias');
            $t->foreign('envio_id', 'fk_0vsb8hk')->references('id')->on('screening_k9_envios');
        });
        Schema::table('screening_k9_dias_correcciones', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1d37kqk')->references('id')->on('screening_k9_dias');
        });
        Schema::table('screening_k9_envios', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_09ksdex')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0erfi7h')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1m521dw')->references('id')->on('usuarios');
        });
        Schema::table('screening_k9_facturas', function (Blueprint $t) {
            $t->foreign('subida_por_id', 'fk_1wy0k7q')->references('id')->on('acceso_roles');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('screening_awb_screenings', function (Blueprint $t) {
            $t->dropForeign('fk_0pqg9px');
        });
        Schema::table('screening_awb_screenings_certificado_pdfs', function (Blueprint $t) {
            $t->dropForeign('fk_0m8egbg');
        });
        Schema::table('screening_certificados', function (Blueprint $t) {
            $t->dropForeign('fk_08ubin1');
            $t->dropForeign('fk_031jhqo');
            $t->dropForeign('fk_04xzgno');
            $t->dropForeign('fk_032ysm5');
        });
        Schema::table('screening_certificados_uld_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_13ta1uj');
        });
        Schema::table('screening_correos', function (Blueprint $t) {
            $t->dropForeign('fk_0kqjti3');
            $t->dropForeign('fk_08mas6p');
            $t->dropForeign('fk_1era2d5');
            $t->dropForeign('fk_09yozgd');
            $t->dropForeign('fk_0wch3pw');
        });
        Schema::table('screening_correos_certificado_pdfs', function (Blueprint $t) {
            $t->dropForeign('fk_0masrfh');
        });
        Schema::table('screening_disparadores', function (Blueprint $t) {
            $t->dropForeign('fk_1agdwqn');
            $t->dropForeign('fk_0caqqnv');
            $t->dropForeign('fk_10uguhe');
        });
        Schema::table('screening_dryrun', function (Blueprint $t) {
            $t->dropForeign('fk_0ubv416');
            $t->dropForeign('fk_15yur1q');
            $t->dropForeign('fk_03w8l2f');
        });
        Schema::table('screening_dryrun_diag', function (Blueprint $t) {
            $t->dropForeign('fk_13dijp0');
        });
        Schema::table('screening_dryrun_escrituras', function (Blueprint $t) {
            $t->dropForeign('fk_0lxd034');
        });
        Schema::table('screening_events', function (Blueprint $t) {
            $t->dropForeign('fk_1tb0fgz');
            $t->dropForeign('fk_0i495ef');
            $t->dropForeign('fk_1x68mgu');
        });
        Schema::table('screening_k9_config', function (Blueprint $t) {
            $t->dropForeign('fk_0fuk329');
            $t->dropForeign('fk_0drymqz');
            $t->dropForeign('fk_1ejk65r');
            $t->dropForeign('fk_0u4urk6');
        });
        Schema::table('screening_k9_config_historial_tarifas', function (Blueprint $t) {
            $t->dropForeign('fk_034gft0');
        });
        Schema::table('screening_k9_config_preset', function (Blueprint $t) {
            $t->dropForeign('fk_0uordjv');
        });
        Schema::table('screening_k9_dias', function (Blueprint $t) {
            $t->dropForeign('fk_0drrj9l');
            $t->dropForeign('fk_0r1bzy6');
            $t->dropForeign('fk_0jhasca');
            $t->dropForeign('fk_0idjt0z');
        });
        Schema::table('screening_k9_dias_bloques', function (Blueprint $t) {
            $t->dropForeign('fk_1qw9ul4');
        });
        Schema::table('screening_k9_dias_plan', function (Blueprint $t) {
            $t->dropForeign('fk_1ec3vqw');
        });
        Schema::table('screening_k9_dias_ultimo_enviado', function (Blueprint $t) {
            $t->dropForeign('fk_1wx6j1o');
        });
        Schema::table('screening_k9_dias_ultimo_enviado_bloques', function (Blueprint $t) {
            $t->dropForeign('fk_1gtl9sw');
        });
        Schema::table('screening_k9_dias_cambios_enviados', function (Blueprint $t) {
            $t->dropForeign('fk_0ah7dmp');
            $t->dropForeign('fk_0vsb8hk');
        });
        Schema::table('screening_k9_dias_correcciones', function (Blueprint $t) {
            $t->dropForeign('fk_1d37kqk');
        });
        Schema::table('screening_k9_envios', function (Blueprint $t) {
            $t->dropForeign('fk_09ksdex');
            $t->dropForeign('fk_0erfi7h');
            $t->dropForeign('fk_1m521dw');
        });
        Schema::table('screening_k9_facturas', function (Blueprint $t) {
            $t->dropForeign('fk_1wy0k7q');
        });
    }
};
