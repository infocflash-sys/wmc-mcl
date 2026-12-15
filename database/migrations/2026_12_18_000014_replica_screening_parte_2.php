<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Screening y K9" (9 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('screening_awb_screening_uploads', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1t3g0ri');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->text('pdf_texto')->nullable();
            $t->text('pdf_url')->nullable();
            $t->string('pdf_path', 106)->nullable();
            $t->string('nombre_archivo', 66)->nullable()->comment('dato personal');
            $t->string('desde_awb', 22)->nullable();
            $t->string('creado_por', 43)->nullable()->comment('dato personal');
            $t->string('creado_por_nombre', 23)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('reject_mensaje', 190)->nullable();
            $t->string('clase', 20)->nullable();
            $t->string('reject_motivo', 20)->nullable();
            $t->string('estado', 20)->nullable();
            $t->boolean('test')->nullable();
            $t->string('handler_full', 65)->nullable();
            $t->string('mcl_representante', 24)->nullable();
            $t->string('handler', 33)->nullable();
            $t->integer('counts_apply')->nullable();
            $t->integer('counts_duplicate')->nullable();
            $t->integer('counts_alerta')->nullable();
            $t->integer('counts_unreadable')->nullable();
            $t->dateTime('screeneadas_en', 3)->nullable();
            $t->string('confirmed_por', 43)->nullable()->comment('dato personal');
            $t->dateTime('confirmed_en', 3)->nullable();
            $t->dateTime('applied_en', 3)->nullable();
            $t->integer('alerta_cantidad')->nullable();
            $t->integer('applied_cantidad')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_awb_screening_uploads');
        ProteccionTransiciones::aplicar('screening_awb_screening_uploads', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_awb_screening_uploads_lineas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1ykmjd9');
            $t->integer('index')->nullable();
            $t->string('raw', 46)->nullable();
            $t->string('format', 20)->nullable();
            $t->string('awb', 22)->nullable();
            $t->string('awb_digits', 21)->nullable();
            $t->string('uld', 190)->nullable();
            $t->integer('piezas')->nullable();
            $t->string('outcome', 20)->nullable();
            $t->unsignedBigInteger('duplicate_of_id')->nullable()->index('ix_09dzuge');
            $t->json('awb_doc_ids')->nullable();
            $t->json('vuelo_ids')->nullable();
            $t->json('vuelos')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_awb_screening_uploads_lineas');

        Schema::create('screening_awb_screenings', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1n7kmsi');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('gmail_mensaje_id')->nullable()->index('ix_01hnvwa');
            $t->string('gmail_asunto', 105)->nullable()->comment('dato personal');
            $t->bigInteger('gmail_interno_fecha')->nullable();
            $t->integer('linea_index')->nullable();
            $t->string('raw_linea', 50)->nullable();
            $t->string('format', 21)->nullable();
            $t->string('awb_numero', 22)->nullable();
            $t->string('awb_digits', 22)->nullable();
            $t->string('left_digits', 22)->nullable();
            $t->integer('piezas_screeneadas')->nullable();
            $t->integer('piezas_total')->nullable();
            $t->string('uld', 20)->nullable();
            $t->integer('uld_total')->nullable();
            $t->dateTime('screeneadas_en', 3)->nullable();
            $t->string('screeneadas_en_tz', 26)->nullable();
            $t->string('handler', 33)->nullable();
            $t->string('mcl_representante', 26)->nullable();
            $t->text('certificado_pdf_url')->nullable();
            $t->unsignedBigInteger('corrida_id')->nullable()->index('ix_0chqzgw');
            $t->dateTime('processed_en', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->json('awb_doc_ids')->nullable();
            $t->json('vuelo_ids')->nullable();
            $t->unsignedBigInteger('duplicate_of_id')->nullable()->index('ix_05vfh75');
            $t->dateTime('applied_desde_pendiente_en', 3)->nullable();
            $t->unsignedBigInteger('alerta_id')->nullable()->index('ix_0olppvj');
            $t->string('alerta_tipo', 28)->nullable();
            $t->dateTime('certificado_pdfs_backfilled_en', 3)->nullable();
            $t->dateTime('applied_en', 3)->nullable();
            $t->string('method', 20)->nullable();
            $t->string('nota', 63)->nullable();
            $t->string('certificado_nombre_archivo', 186)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('manual_entry_id')->nullable()->index('ix_1vlhfoh');
            $t->string('creado_por', 44)->nullable()->comment('dato personal');
            $t->string('fuente', 23)->nullable();
            $t->unsignedBigInteger('upload_id')->nullable()->index('ix_13n1sdv');
            $t->unsignedBigInteger('subido_por_id')->nullable()->index('ix_0dkc8w4');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_awb_screenings');
        ProteccionTransiciones::aplicar('screening_awb_screenings', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_awb_screenings_certificado_pdfs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0m8egbg');
            $t->text('url')->nullable();
            $t->string('nombre_archivo', 36)->nullable()->comment('dato personal');
            $t->string('clase', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_awb_screenings_certificado_pdfs');

        Schema::create('screening_certificados', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_07knsei');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('gmail_mensaje_id', 26)->nullable()->comment('dato personal');
            $t->string('gmail_asunto', 105)->nullable()->comment('dato personal');
            $t->string('gmail_desde', 58)->nullable()->comment('dato personal');
            $t->string('gmail_fecha', 41)->nullable()->comment('dato personal');
            $t->string('screener_empresa', 20)->nullable();
            $t->string('screener_nombre', 33)->nullable()->comment('dato personal');
            $t->string('screening_fecha', 190)->nullable();
            $t->string('screening_hora', 20)->nullable();
            $t->string('mcl_representante', 26)->nullable();
            $t->string('tsa_entry', 20)->nullable();
            $t->integer('total_ulds')->nullable();
            $t->text('doc_url')->nullable();
            $t->string('doc_nombre_archivo', 60)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_08ubin1');
            $t->string('estado', 22)->nullable();
            $t->dateTime('processed_en', 3)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->dateTime('retried_en', 3)->nullable();
            $t->integer('matched_ulds')->nullable();
            $t->string('fuente', 23)->nullable();
            $t->date('extracted_fecha')->nullable();
            $t->string('extracted_hora', 20)->nullable();
            $t->string('extracted_phantom_screener', 33)->nullable();
            $t->string('extracted_mcl_representante', 27)->nullable();
            $t->string('extracted_tsa_entry', 26)->nullable();
            $t->json('extracted_uld_lineas')->nullable();
            $t->dateTime('rematched_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_certificados');
        ProteccionTransiciones::aplicar('screening_certificados', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_certificados_uld_lineas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_13ta1uj');
            $t->string('pallet_numero', 24)->nullable();
            $t->string('awb', 23)->nullable();
            $t->integer('piezas')->nullable();
            $t->boolean('matched')->nullable();
            $t->unsignedBigInteger('pallet_tag_id')->nullable()->index('ix_087a5ck')->comment('referencia parcial (100 % de los ids existe)');
            $t->string('pallet_tag_id_origen', 80)->nullable();
            $t->string('original_pallet_numero', 23)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_certificados_uld_lineas');

        Schema::create('screening_correos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1ubfzcz');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('gmail_mensaje_id')->nullable()->index('ix_0kqjti3');
            $t->unsignedBigInteger('gmail_thread_id')->nullable()->index('ix_15a2kry')->comment('referencia parcial (100 % de los ids existe)');
            $t->string('gmail_thread_id_origen', 80)->nullable();
            $t->string('gmail_rfc_mensaje_id', 90)->nullable()->comment('dato personal');
            $t->string('gmail_asunto', 105)->nullable()->comment('dato personal');
            $t->string('gmail_desde', 56)->nullable()->comment('dato personal');
            $t->string('gmail_fecha', 41)->nullable()->comment('dato personal');
            $t->bigInteger('gmail_interno_fecha')->nullable();
            $t->dateTime('screeneadas_en', 3)->nullable();
            $t->string('handler', 33)->nullable();
            $t->string('mcl_representante', 26)->nullable();
            $t->string('format', 20)->nullable();
            $t->integer('linea_cantidad')->nullable();
            $t->text('certificado_pdf_url')->nullable();
            $t->string('certificado_pdf_nombre_archivo', 36)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('corrida_id')->nullable()->index('ix_08mas6p');
            $t->dateTime('processed_en', 3)->nullable();
            $t->dateTime('certificado_pdfs_backfilled_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_correos');
        ProteccionTransiciones::aplicar('screening_correos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_correos_certificado_pdfs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0masrfh');
            $t->text('url')->nullable();
            $t->string('nombre_archivo', 36)->nullable()->comment('dato personal');
            $t->string('clase', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_correos_certificado_pdfs');

        Schema::create('screening_disparadores', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0htp3id');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('fecha_modo', 24)->nullable();
            $t->string('triggered_por', 45)->nullable()->comment('dato personal');
            $t->date('desde_fecha')->nullable();
            $t->string('hasta_fecha', 190)->nullable();
            $t->boolean('reprocess_failed')->nullable();
            $t->dateTime('triggered_en', 3)->nullable();
            $t->dateTime('started_en', 3)->nullable();
            $t->string('resultado_estado', 20)->nullable();
            $t->integer('resultado_cantidad')->nullable();
            $t->integer('resultado_reprocessed')->nullable();
            $t->integer('resultado_flightsrecalculated')->nullable();
            $t->string('resultado_error', 23)->nullable();
            $t->dateTime('finished_en', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('creado_por', 32)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('error', 23)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_disparadores');
        ProteccionTransiciones::aplicar('screening_disparadores', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['screening_awb_screening_uploads', 'screening_awb_screening_uploads_lineas', 'screening_awb_screenings', 'screening_awb_screenings_certificado_pdfs', 'screening_certificados', 'screening_certificados_uld_lineas', 'screening_correos', 'screening_correos_certificado_pdfs', 'screening_disparadores']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
