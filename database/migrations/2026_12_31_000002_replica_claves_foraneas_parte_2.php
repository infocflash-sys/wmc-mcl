<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 2).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('integ_hoja_sincronizacion_global', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1drjs0b')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0soql73')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_12k13za')->references('id')->on('usuarios');
        });
        Schema::table('integ_hoja_sincronizacion_instantaneas', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_1wqau7r')->references('id')->on('integ_hoja_sincronizacion_configs');
            $t->foreign('estado_id', 'fk_0r55yg3')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0i6zh2f')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1xvtczy')->references('id')->on('usuarios');
        });
        Schema::table('integ_hoja_sincronizacion_pedidos', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_1gzanuc')->references('id')->on('integ_hoja_sincronizacion_configs');
            $t->foreign('estado_id', 'fk_1blrpj4')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1o54m10')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1erxbd9')->references('id')->on('usuarios');
        });
        Schema::table('integ_hoja_sincronizacion_prueba_corridas', function (Blueprint $t) {
            $t->foreign('cliente_id', 'fk_190oiix')->references('id')->on('integ_hoja_sincronizacion_configs');
            $t->foreign('estado_id', 'fk_1nuhkil')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1npk9g9')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0sue0c0')->references('id')->on('usuarios');
        });
        Schema::table('integ_hoja_sincronizacion_prueba_corridas_k1l9s8', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0c9lo4s')->references('id')->on('integ_hoja_sincronizacion_prueba_corridas');
        });
        Schema::table('integ_hoja_sincronizacion_prueba_corridas_16n8ce', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_16gjd6n')->references('id')->on('integ_hoja_sincronizacion_prueba_corridas');
            $t->foreign('cliente_id', 'fk_0p3mc81')->references('id')->on('integ_hoja_sincronizacion_configs');
        });
        Schema::table('integ_hoja_sincronizacion_prueba_corridas_issues', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1rou2iq')->references('id')->on('integ_hoja_sincronizacion_prueba_corridas');
        });
        Schema::table('integ_hoja_sincronizacion_prueba_corridas_avisos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_07lkuzd')->references('id')->on('integ_hoja_sincronizacion_prueba_corridas');
        });
        Schema::table('integ_hoja_sincronizacion_vuelo_auditoria', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1u9d3b6')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0k0iwhy')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1fryb67')->references('id')->on('usuarios');
        });
        Schema::table('integ_iac_config', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1fldorz')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1nb7for')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0hk2xdu')->references('id')->on('usuarios');
        });
        Schema::table('integ_seguimiento_config', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1uawo9p')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1g6kx3t')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0wcixrk')->references('id')->on('usuarios');
        });
        Schema::table('integ_seguimiento_config_ultimo_corrida_debug', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_0jsegwv')->references('id')->on('integ_seguimiento_config');
        });
        Schema::table('integ_seguimiento_config_ultimo_corrida_errores', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1x2u5fk')->references('id')->on('integ_seguimiento_config');
        });
        Schema::table('integ_transport_hoja_alertas', function (Blueprint $t) {
            $t->foreign('called_por_id', 'fk_035subf')->references('id')->on('acceso_roles');
            $t->foreign('estado_id', 'fk_1n3qvpe')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0po8qh2')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0n647wv')->references('id')->on('usuarios');
        });
        Schema::table('integ_transport_hoja_config', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0w8s26s')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1n0528g')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0qc48rd')->references('id')->on('usuarios');
        });
        Schema::table('integ_transport_hoja_corridas', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0rbo8ul')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0ihnngp')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0bmfasg')->references('id')->on('usuarios');
        });
        Schema::table('integ_transport_hoja_global', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1krt1sl')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1qvo6q9')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0nqvjlk')->references('id')->on('usuarios');
        });
        Schema::table('integ_workspace_sincronizacion_corridas', function (Blueprint $t) {
            $t->foreign('impersonando_id', 'fk_1lcl5pj')->references('id')->on('acceso_roles');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('integ_hoja_sincronizacion_global', function (Blueprint $t) {
            $t->dropForeign('fk_1drjs0b');
            $t->dropForeign('fk_0soql73');
            $t->dropForeign('fk_12k13za');
        });
        Schema::table('integ_hoja_sincronizacion_instantaneas', function (Blueprint $t) {
            $t->dropForeign('fk_1wqau7r');
            $t->dropForeign('fk_0r55yg3');
            $t->dropForeign('fk_0i6zh2f');
            $t->dropForeign('fk_1xvtczy');
        });
        Schema::table('integ_hoja_sincronizacion_pedidos', function (Blueprint $t) {
            $t->dropForeign('fk_1gzanuc');
            $t->dropForeign('fk_1blrpj4');
            $t->dropForeign('fk_1o54m10');
            $t->dropForeign('fk_1erxbd9');
        });
        Schema::table('integ_hoja_sincronizacion_prueba_corridas', function (Blueprint $t) {
            $t->dropForeign('fk_190oiix');
            $t->dropForeign('fk_1nuhkil');
            $t->dropForeign('fk_1npk9g9');
            $t->dropForeign('fk_0sue0c0');
        });
        Schema::table('integ_hoja_sincronizacion_prueba_corridas_k1l9s8', function (Blueprint $t) {
            $t->dropForeign('fk_0c9lo4s');
        });
        Schema::table('integ_hoja_sincronizacion_prueba_corridas_16n8ce', function (Blueprint $t) {
            $t->dropForeign('fk_16gjd6n');
            $t->dropForeign('fk_0p3mc81');
        });
        Schema::table('integ_hoja_sincronizacion_prueba_corridas_issues', function (Blueprint $t) {
            $t->dropForeign('fk_1rou2iq');
        });
        Schema::table('integ_hoja_sincronizacion_prueba_corridas_avisos', function (Blueprint $t) {
            $t->dropForeign('fk_07lkuzd');
        });
        Schema::table('integ_hoja_sincronizacion_vuelo_auditoria', function (Blueprint $t) {
            $t->dropForeign('fk_1u9d3b6');
            $t->dropForeign('fk_0k0iwhy');
            $t->dropForeign('fk_1fryb67');
        });
        Schema::table('integ_iac_config', function (Blueprint $t) {
            $t->dropForeign('fk_1fldorz');
            $t->dropForeign('fk_1nb7for');
            $t->dropForeign('fk_0hk2xdu');
        });
        Schema::table('integ_seguimiento_config', function (Blueprint $t) {
            $t->dropForeign('fk_1uawo9p');
            $t->dropForeign('fk_1g6kx3t');
            $t->dropForeign('fk_0wcixrk');
        });
        Schema::table('integ_seguimiento_config_ultimo_corrida_debug', function (Blueprint $t) {
            $t->dropForeign('fk_0jsegwv');
        });
        Schema::table('integ_seguimiento_config_ultimo_corrida_errores', function (Blueprint $t) {
            $t->dropForeign('fk_1x2u5fk');
        });
        Schema::table('integ_transport_hoja_alertas', function (Blueprint $t) {
            $t->dropForeign('fk_035subf');
            $t->dropForeign('fk_1n3qvpe');
            $t->dropForeign('fk_0po8qh2');
            $t->dropForeign('fk_0n647wv');
        });
        Schema::table('integ_transport_hoja_config', function (Blueprint $t) {
            $t->dropForeign('fk_0w8s26s');
            $t->dropForeign('fk_1n0528g');
            $t->dropForeign('fk_0qc48rd');
        });
        Schema::table('integ_transport_hoja_corridas', function (Blueprint $t) {
            $t->dropForeign('fk_0rbo8ul');
            $t->dropForeign('fk_0ihnngp');
            $t->dropForeign('fk_0bmfasg');
        });
        Schema::table('integ_transport_hoja_global', function (Blueprint $t) {
            $t->dropForeign('fk_1krt1sl');
            $t->dropForeign('fk_1qvo6q9');
            $t->dropForeign('fk_0nqvjlk');
        });
        Schema::table('integ_workspace_sincronizacion_corridas', function (Blueprint $t) {
            $t->dropForeign('fk_1lcl5pj');
        });
    }
};
