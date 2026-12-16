<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLAVES FORANEAS de la replica (parte 7).
 * Solo se declaran donde el 100 % de los ids de origen existe en la tabla de destino; las referencias parciales quedan indexadas y con su id original.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Agrega las claves foraneas de las tablas replicadas (creadas en las migraciones anteriores). */
    public function up(): void
    {
        Schema::table('screening_ajustes', function (Blueprint $t) {
            $t->foreign('lock_corrida_id', 'fk_0u9xb8f')->references('id')->on('screening_awb_screening_corridas');
            $t->foreign('ultimo_corrida_id', 'fk_1yo9o42')->references('id')->on('screening_awb_screening_corridas');
            $t->foreign('estado_id', 'fk_0u5tlib')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0odqpbb')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0eo40b2')->references('id')->on('usuarios');
        });
        Schema::table('screening_ajustes_screening_settings', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_002ijai')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0j3cupa')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0jk1c4n')->references('id')->on('usuarios');
        });
        Schema::table('screening_alertas', function (Blueprint $t) {
            $t->foreign('gmail_mensaje_id', 'fk_05ll1rm')->references('id')->on('screening_correos');
            $t->foreign('gmail_thread_id', 'fk_0rrc9ev')->references('id')->on('screening_correos');
            $t->foreign('screening_id', 'fk_1djid2s')->references('id')->on('screening_awb_screenings');
            $t->foreign('estado_id', 'fk_1g07sds')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1oxxs8k')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0t4eh4t')->references('id')->on('usuarios');
        });
        Schema::table('screening_alertas_certificado_pdfs', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1he2i38')->references('id')->on('screening_alertas');
        });
        Schema::table('screening_alertas_options', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_135va2d')->references('id')->on('screening_alertas');
        });
        Schema::table('screening_awb_screening_corridas', function (Blueprint $t) {
            $t->foreign('corrida_id', 'fk_0vgg1u7')->references('id')->on('screening_awb_screening_corridas');
            $t->foreign('estado_id', 'fk_178ktxj')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1m0d0oz')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1k0xfca')->references('id')->on('usuarios');
        });
        Schema::table('screening_awb_screening_corridas_details', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_178ya34')->references('id')->on('screening_awb_screening_corridas');
            $t->foreign('id_id', 'fk_1xf66lb')->references('id')->on('screening_awb_screenings');
            $t->foreign('duplicate_of_id', 'fk_12o5tqr')->references('id')->on('screening_awb_screenings');
        });
        Schema::table('screening_awb_screening_disparadores', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0ae5rk7')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_164nksj')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0l03162')->references('id')->on('usuarios');
        });
        Schema::table('screening_awb_screening_docs', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_0j0l5zj')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_116t6tn')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_1qk6fvm')->references('id')->on('usuarios');
        });
        Schema::table('screening_awb_screening_docs_archivos', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1vgiq3l')->references('id')->on('screening_awb_screening_docs');
        });
        Schema::table('screening_awb_screening_manual', function (Blueprint $t) {
            $t->foreign('screening_id', 'fk_03kc6mi')->references('id')->on('screening_awb_screenings');
            $t->foreign('estado_id', 'fk_0hey7ny')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_0zftft6')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_0jfxflv')->references('id')->on('usuarios');
        });
        Schema::table('screening_awb_screening_uploads', function (Blueprint $t) {
            $t->foreign('estado_id', 'fk_1vzrphg')->references('id')->on('estados');
            $t->foreign('creado_por_id', 'fk_1teq1xc')->references('id')->on('usuarios');
            $t->foreign('actualizado_por_id', 'fk_16cgbyh')->references('id')->on('usuarios');
        });
        Schema::table('screening_awb_screening_uploads_lineas', function (Blueprint $t) {
            $t->foreign('padre_id', 'fk_1ykmjd9')->references('id')->on('screening_awb_screening_uploads');
            $t->foreign('duplicate_of_id', 'fk_09dzuge')->references('id')->on('screening_awb_screenings');
        });
        Schema::table('screening_awb_screenings', function (Blueprint $t) {
            $t->foreign('gmail_mensaje_id', 'fk_01hnvwa')->references('id')->on('screening_correos');
            $t->foreign('corrida_id', 'fk_0chqzgw')->references('id')->on('screening_awb_screening_corridas');
            $t->foreign('duplicate_of_id', 'fk_05vfh75')->references('id')->on('screening_awb_screenings');
            $t->foreign('alerta_id', 'fk_0olppvj')->references('id')->on('screening_awb_screenings');
            $t->foreign('manual_entry_id', 'fk_1vlhfoh')->references('id')->on('screening_awb_screening_manual');
            $t->foreign('upload_id', 'fk_13n1sdv')->references('id')->on('screening_awb_screening_uploads');
        });
    }

    /** Quita estas claves foraneas. */
    public function down(): void
    {
        Schema::table('screening_ajustes', function (Blueprint $t) {
            $t->dropForeign('fk_0u9xb8f');
            $t->dropForeign('fk_1yo9o42');
            $t->dropForeign('fk_0u5tlib');
            $t->dropForeign('fk_0odqpbb');
            $t->dropForeign('fk_0eo40b2');
        });
        Schema::table('screening_ajustes_screening_settings', function (Blueprint $t) {
            $t->dropForeign('fk_002ijai');
            $t->dropForeign('fk_0j3cupa');
            $t->dropForeign('fk_0jk1c4n');
        });
        Schema::table('screening_alertas', function (Blueprint $t) {
            $t->dropForeign('fk_05ll1rm');
            $t->dropForeign('fk_0rrc9ev');
            $t->dropForeign('fk_1djid2s');
            $t->dropForeign('fk_1g07sds');
            $t->dropForeign('fk_1oxxs8k');
            $t->dropForeign('fk_0t4eh4t');
        });
        Schema::table('screening_alertas_certificado_pdfs', function (Blueprint $t) {
            $t->dropForeign('fk_1he2i38');
        });
        Schema::table('screening_alertas_options', function (Blueprint $t) {
            $t->dropForeign('fk_135va2d');
        });
        Schema::table('screening_awb_screening_corridas', function (Blueprint $t) {
            $t->dropForeign('fk_0vgg1u7');
            $t->dropForeign('fk_178ktxj');
            $t->dropForeign('fk_1m0d0oz');
            $t->dropForeign('fk_1k0xfca');
        });
        Schema::table('screening_awb_screening_corridas_details', function (Blueprint $t) {
            $t->dropForeign('fk_178ya34');
            $t->dropForeign('fk_1xf66lb');
            $t->dropForeign('fk_12o5tqr');
        });
        Schema::table('screening_awb_screening_disparadores', function (Blueprint $t) {
            $t->dropForeign('fk_0ae5rk7');
            $t->dropForeign('fk_164nksj');
            $t->dropForeign('fk_0l03162');
        });
        Schema::table('screening_awb_screening_docs', function (Blueprint $t) {
            $t->dropForeign('fk_0j0l5zj');
            $t->dropForeign('fk_116t6tn');
            $t->dropForeign('fk_1qk6fvm');
        });
        Schema::table('screening_awb_screening_docs_archivos', function (Blueprint $t) {
            $t->dropForeign('fk_1vgiq3l');
        });
        Schema::table('screening_awb_screening_manual', function (Blueprint $t) {
            $t->dropForeign('fk_03kc6mi');
            $t->dropForeign('fk_0hey7ny');
            $t->dropForeign('fk_0zftft6');
            $t->dropForeign('fk_0jfxflv');
        });
        Schema::table('screening_awb_screening_uploads', function (Blueprint $t) {
            $t->dropForeign('fk_1vzrphg');
            $t->dropForeign('fk_1teq1xc');
            $t->dropForeign('fk_16cgbyh');
        });
        Schema::table('screening_awb_screening_uploads_lineas', function (Blueprint $t) {
            $t->dropForeign('fk_1ykmjd9');
            $t->dropForeign('fk_09dzuge');
        });
        Schema::table('screening_awb_screenings', function (Blueprint $t) {
            $t->dropForeign('fk_01hnvwa');
            $t->dropForeign('fk_0chqzgw');
            $t->dropForeign('fk_05vfh75');
            $t->dropForeign('fk_0olppvj');
            $t->dropForeign('fk_1vlhfoh');
            $t->dropForeign('fk_13n1sdv');
        });
    }
};
