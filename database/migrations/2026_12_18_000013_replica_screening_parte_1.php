<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Screening y K9" (11 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('screening_ajustes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1d6r1i1');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('ultimo_corrida_estado', 20)->nullable();
            $t->string('switched_real_por', 54)->nullable()->comment('dato personal');
            $t->boolean('prueba_corrida')->nullable();
            $t->dateTime('switched_real_en', 3)->nullable();
            $t->boolean('habilitado')->nullable();
            $t->boolean('ultimo_corrida_prueba')->nullable();
            $t->boolean('mail_habilitado')->nullable();
            $t->json('mail_hasta')->nullable();
            $t->json('mail_cc')->nullable();
            $t->integer('ultimo_corrida_cantidad')->nullable();
            $t->unsignedBigInteger('lock_corrida_id')->nullable()->index('ix_0u9xb8f');
            $t->dateTime('ultimo_attempt_en', 3)->nullable();
            $t->dateTime('ultimo_corrida', 3)->nullable();
            $t->unsignedBigInteger('ultimo_corrida_id')->nullable()->index('ix_1yo9o42');
            $t->string('lock_until', 190)->nullable();
            $t->string('gmail_cuenta', 36)->nullable()->comment('dato personal');
            $t->string('ultimo_error', 23)->nullable();
            $t->dateTime('ultimo_error_en', 3)->nullable();
            $t->dateTime('disabled_en', 3)->nullable();
            $t->string('disabled_por', 57)->nullable()->comment('dato personal');
            $t->string('disabled_motivo', 153)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_ajustes');
        ProteccionTransiciones::aplicar('screening_ajustes', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_ajustes_screening_settings', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1ya310w');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('gmail_cuenta', 38)->nullable()->comment('dato personal');
            $t->json('phantom_k9_correos')->nullable();
            $t->boolean('habilitado')->nullable();
            $t->json('mcl_alerta_correos')->nullable();
            $t->string('ultimo_corrida_estado', 20)->nullable();
            $t->integer('ultimo_corrida_retried')->nullable();
            $t->integer('ultimo_search_found')->nullable();
            $t->json('ultimo_corrida_diag')->nullable();
            $t->integer('ultimo_corrida_cantidad')->nullable();
            $t->integer('gmail_messages_total')->nullable();
            $t->dateTime('ultimo_corrida', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_ajustes_screening_settings');
        ProteccionTransiciones::aplicar('screening_ajustes_screening_settings', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_alertas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1eunlgq');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('alerta_tipo', 28)->nullable();
            $t->string('category', 20)->nullable();
            $t->string('raw_linea', 50)->nullable();
            $t->string('awb_leido', 22)->nullable();
            $t->string('awb_digits', 22)->nullable();
            $t->string('left_digits', 22)->nullable();
            $t->string('uld', 20)->nullable();
            $t->integer('piezas_screeneadas')->nullable();
            $t->json('suggestion')->nullable();
            $t->dateTime('screeneadas_en', 3)->nullable();
            $t->string('handler', 33)->nullable();
            $t->unsignedBigInteger('gmail_mensaje_id')->nullable()->index('ix_05ll1rm');
            $t->unsignedBigInteger('gmail_thread_id')->nullable()->index('ix_0rrc9ev');
            $t->string('gmail_rfc_mensaje_id', 57)->nullable()->comment('dato personal');
            $t->string('gmail_asunto', 63)->nullable()->comment('dato personal');
            $t->bigInteger('gmail_interno_fecha')->nullable();
            $t->text('certificado_pdf_url')->nullable();
            $t->unsignedBigInteger('screening_id')->nullable()->index('ix_1djid2s');
            $t->string('estado', 20)->nullable();
            $t->boolean('resolved')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('mail_estado', 24)->nullable()->comment('dato personal');
            $t->dateTime('certificado_pdfs_backfilled_en', 3)->nullable();
            $t->dateTime('resolved_en', 3)->nullable();
            $t->string('resolution', 20)->nullable();
            $t->json('mail')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_alertas');
        ProteccionTransiciones::aplicar('screening_alertas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_alertas_certificado_pdfs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1he2i38');
            $t->text('url')->nullable();
            $t->string('nombre_archivo', 36)->nullable()->comment('dato personal');
            $t->string('clase', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_alertas_certificado_pdfs');

        Schema::create('screening_alertas_options', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_135va2d');
            $t->string('awb_numero', 22)->nullable();
            $t->string('awb_digits', 21)->nullable();
            $t->integer('piezas')->nullable();
            $t->boolean('piezas_match')->nullable();
            $t->json('vuelos')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_alertas_options');

        Schema::create('screening_awb_screening_corridas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1r8atvh');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('corrida_id')->nullable()->index('ix_0vgg1u7');
            $t->string('fuente', 20)->nullable();
            $t->string('triggered_por', 44)->nullable()->comment('dato personal');
            $t->boolean('prueba_corrida')->nullable();
            $t->dateTime('started_en', 3)->nullable();
            $t->integer('correos_found')->nullable();
            $t->integer('correos_new')->nullable();
            $t->integer('lineas')->nullable();
            $t->integer('applied')->nullable();
            $t->integer('duplicates')->nullable();
            $t->integer('uld_pendiente')->nullable();
            $t->integer('unreadable')->nullable();
            $t->integer('alertas_typo')->nullable();
            $t->integer('alertas_not_found')->nullable();
            $t->integer('alertas_resolved')->nullable();
            $t->integer('mails_enviado')->nullable();
            $t->integer('mails_held')->nullable();
            $t->integer('awbs_actualizado')->nullable();
            $t->json('errores')->nullable();
            $t->string('query', 68)->nullable();
            $t->string('estado', 20)->nullable();
            $t->dateTime('finished_en', 3)->nullable();
            $t->integer('awbs_resynced')->nullable();
            $t->json('awbs_resynced_list')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_awb_screening_corridas');
        ProteccionTransiciones::aplicar('screening_awb_screening_corridas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_awb_screening_corridas_details', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_178ya34');
            $t->unsignedBigInteger('id_id')->nullable()->index('ix_1xf66lb');
            $t->string('raw', 50)->nullable();
            $t->dateTime('screeneadas_en', 3)->nullable();
            $t->string('resultado', 24)->nullable();
            $t->string('awb', 23)->nullable();
            $t->integer('piezas')->nullable();
            $t->json('vuelos')->nullable();
            $t->string('uld', 20)->nullable();
            $t->string('alerta_tipo', 28)->nullable();
            $t->string('suggestion', 22)->nullable();
            $t->unsignedBigInteger('duplicate_of_id')->nullable()->index('ix_12o5tqr');
            $t->string('vuelo', 40)->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('pcs', 20)->nullable();
            $t->integer('certificados')->nullable();
            $t->string('rule', 20)->nullable();
            $t->string('resolution', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_awb_screening_corridas_details');

        Schema::create('screening_awb_screening_disparadores', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_096re65');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('creado_por', 44)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->dateTime('started_en', 3)->nullable();
            $t->json('resultado')->nullable();
            $t->dateTime('finished_en', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('nota', 51)->nullable();
            $t->boolean('backfill_pdfs')->nullable();
            $t->boolean('prueba_corrida')->nullable();
            $t->integer('dias')->nullable();
            $t->boolean('desde_inicio')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_awb_screening_disparadores');
        ProteccionTransiciones::aplicar('screening_awb_screening_disparadores', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_awb_screening_docs', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_04t5h9x');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('awb_numero', 22)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_awb_screening_docs');
        ProteccionTransiciones::aplicar('screening_awb_screening_docs', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_awb_screening_docs_archivos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1vgiq3l');
            $t->string('origen_id', 30)->nullable();
            $t->string('nombre', 62)->nullable()->comment('dato personal');
            $t->text('url')->nullable();
            $t->string('path', 118)->nullable();
            $t->string('content_tipo', 25)->nullable();
            $t->integer('tamano')->nullable();
            $t->string('subido_por', 44)->nullable()->comment('dato personal');
            $t->dateTime('subido_en', 3)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_awb_screening_docs_archivos');

        Schema::create('screening_awb_screening_manual', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1awcrdg');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('awb_numero', 22)->nullable();
            $t->integer('piezas')->nullable();
            $t->string('nota', 63)->nullable();
            $t->string('creado_por', 44)->nullable()->comment('dato personal');
            $t->string('creado_por_nombre', 23)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('clase', 21)->nullable();
            $t->text('pdf_url')->nullable();
            $t->text('pdf_path')->nullable();
            $t->string('nombre_archivo', 186)->nullable()->comment('dato personal');
            $t->dateTime('processed_en', 3)->nullable();
            $t->string('error', 47)->nullable();
            $t->string('estado', 20)->nullable();
            $t->unsignedBigInteger('screening_id')->nullable()->index('ix_03kc6mi');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_awb_screening_manual');
        ProteccionTransiciones::aplicar('screening_awb_screening_manual', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['screening_ajustes', 'screening_ajustes_screening_settings', 'screening_alertas', 'screening_alertas_certificado_pdfs', 'screening_alertas_options', 'screening_awb_screening_corridas', 'screening_awb_screening_corridas_details', 'screening_awb_screening_disparadores', 'screening_awb_screening_docs', 'screening_awb_screening_docs_archivos', 'screening_awb_screening_manual']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
