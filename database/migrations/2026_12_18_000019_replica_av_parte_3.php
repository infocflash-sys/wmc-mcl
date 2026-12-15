<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Avianca / Tampa (vista aerolinea)" (6 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('av_tampa_cargo_facturas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0v5t3mh');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('factura_numero', 21)->nullable();
            $t->string('cliente_nombre', 25)->nullable()->comment('dato personal');
            $t->string('cliente_direccion', 54)->nullable()->comment('dato personal');
            $t->string('periodo_etiqueta', 30)->nullable();
            $t->date('periodo_inicio')->nullable();
            $t->date('periodo_fin')->nullable();
            $t->date('issue_fecha')->nullable();
            $t->date('vencimiento_fecha')->nullable();
            $t->string('plazo', 20)->nullable();
            $t->string('reference', 29)->nullable();
            $t->decimal('tarifa_per_kg', 18, 4)->nullable();
            $t->integer('total_kg')->nullable();
            $t->decimal('total_monto', 18, 4)->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('fuente_excel_almacenaje_path', 101)->nullable();
            $t->string('fuente_excel_nombre_archivo', 58)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('origen_creado_por_id')->nullable()->index('ix_19f6680');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_tampa_cargo_facturas');
        ProteccionTransiciones::aplicar('av_tampa_cargo_facturas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_vuelo_awbs', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_16ri0z4');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('awb_numero', 23)->nullable();
            $t->boolean('mercancia_peligrosa')->nullable();
            $t->boolean('baterias_litio')->nullable();
            $t->text('baterias_litio_detail')->nullable();
            $t->integer('screeneadas_pcs')->nullable();
            $t->string('screening_estado', 20)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('doc_awb_nombre_archivo', 89)->nullable()->comment('dato personal');
            $t->text('doc_awb_url')->nullable();
            $t->dateTime('ai_processed_en', 3)->nullable();
            $t->string('agente_nombre', 129)->nullable()->comment('dato personal');
            $t->double('gross_peso_kg')->nullable();
            $t->text('consignatario_nombre')->nullable()->comment('dato personal');
            $t->double('chw_kg')->nullable();
            $t->string('iac', 71)->nullable();
            $t->string('embarcador_telefono', 38)->nullable()->comment('dato personal');
            $t->string('ai_estado', 20)->nullable();
            $t->string('ai_error', 36)->nullable();
            $t->integer('piezas')->nullable();
            $t->text('nature_of_goods')->nullable();
            $t->text('embarcador_nombre')->nullable()->comment('dato personal');
            $t->integer('scr_pcs')->nullable();
            $t->integer('scr_pcs_other')->nullable();
            $t->string('scr_mcl_representante', 26)->nullable();
            $t->boolean('scr_over')->nullable();
            $t->string('scr_estado', 20)->nullable();
            $t->integer('scr_pcs_k9')->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('manifiesto_estado', 20)->nullable();
            $t->string('scr_rule', 20)->nullable();
            $t->string('scr_agente', 33)->nullable();
            $t->text('scr_certificado_url')->nullable();
            $t->dateTime('scr_fecha', 3)->nullable();
            $t->integer('scr_certificado_cantidad')->nullable();
            $t->dateTime('scr_actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_04m4c6f');
            $t->integer('total_pcs_in_pallets')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->json('mercancia_peligrosa_codes')->nullable();
            $t->boolean('av_manually_edited')->nullable();
            $t->dateTime('moved_en', 3)->nullable();
            $t->string('removed_en', 20)->nullable();
            $t->unsignedBigInteger('moved_desde_vuelo_id')->nullable()->index('ix_1uy3s1t')->comment('referencia parcial (64 % de los ids existe)');
            $t->string('moved_desde_vuelo_id_origen', 80)->nullable();
            $t->string('removal_motivo_detail', 53)->nullable();
            $t->string('removed_por', 20)->nullable()->comment('dato personal');
            $t->string('removal_motivo', 20)->nullable();
            $t->string('moved_por', 62)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('av_sincronizacion_fuente_id')->nullable()->index('ix_1l0wcg1');
            $t->unsignedBigInteger('af_booking_id')->nullable()->index('ix_1jx1iz7')->comment('referencia parcial (95 % de los ids existe)');
            $t->string('af_booking_id_origen', 80)->nullable();
            $t->unsignedBigInteger('af_doc_recepcion_id')->nullable()->index('ix_08ivwtj')->comment('referencia parcial (100 % de los ids existe)');
            $t->string('af_doc_recepcion_id_origen', 80)->nullable();
            $t->json('doc_consolidated_en')->nullable();
            $t->boolean('billable')->nullable();
            $t->dateTime('af_enlazada_en', 3)->nullable();
            $t->string('af_enlazada_por', 43)->nullable();
            $t->string('almacen_numero', 20)->nullable();
            $t->string('recepcion_estado', 20)->nullable();
            $t->integer('recibido_peso_kg')->nullable();
            $t->integer('recibido_piezas')->nullable();
            $t->string('scr_corregido_de', 20)->nullable();
            $t->string('scr_corregido_motivo', 89)->nullable();
            $t->dateTime('scr_corregido_en', 3)->nullable();
            $t->unsignedBigInteger('scr_corregido_por_id')->nullable()->index('ix_0u84dj5');
            $t->boolean('manually_completado')->nullable();
            $t->string('inv_estado_manual_estado', 20)->nullable();
            $t->string('inv_estado_manual_por', 44)->nullable();
            $t->dateTime('inv_estado_manual_en', 3)->nullable();
            $t->integer('whr_excepcion')->nullable();
            $t->double('cargo_excepcion')->nullable();
            $t->text('ai_raw_respuesta')->nullable();
            $t->text('doc_mercancia_peligrosa_url')->nullable();
            $t->string('doc_mercancia_peligrosa_nombre_archivo', 34)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_vuelo_awbs');
        ProteccionTransiciones::aplicar('av_vuelo_awbs', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_vuelo_awbs_scr_certificados', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_10vjr9a');
            $t->unsignedBigInteger('id_id')->nullable()->index('ix_1pgnptd');
            $t->string('method', 20)->nullable();
            $t->string('uld', 20)->nullable();
            $t->dateTime('screeneadas_en', 3)->nullable();
            $t->integer('piezas')->nullable();
            $t->boolean('counted')->nullable();
            $t->string('handler', 33)->nullable();
            $t->string('mcl_representante', 26)->nullable();
            $t->string('nota', 63)->nullable();
            $t->text('certificado_pdf_url')->nullable();
            $t->json('certificado_pdfs')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_vuelo_awbs_scr_certificados');

        Schema::create('av_vuelo_awbs_doc_extra_archivos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_14s2zcm');
            $t->text('url')->nullable();
            $t->string('nombre_archivo', 77)->nullable()->comment('dato personal');
            $t->dateTime('subido_en', 3)->nullable();
            $t->string('subido_por', 44)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_vuelo_awbs_doc_extra_archivos');

        Schema::create('av_vuelos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_134w3p7');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('vuelo_numero', 27)->nullable();
            $t->dateTime('etd', 3)->nullable();
            $t->string('destino', 20)->nullable();
            $t->string('origen', 20)->nullable();
            $t->boolean('screening_completo')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 44)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('av_sincronizacion_fuente_id')->nullable()->index('ix_0nlbqcq');
            $t->unsignedBigInteger('af_vuelo_id')->nullable()->index('ix_1evduj8')->comment('referencia parcial (96 % de los ids existe)');
            $t->string('af_vuelo_id_origen', 80)->nullable();
            $t->boolean('has_mercancia_peligrosa')->nullable();
            $t->boolean('has_baterias_litio')->nullable();
            $t->integer('total_awbs')->nullable();
            $t->integer('total_piezas')->nullable();
            $t->decimal('total_gross_kg', 18, 4)->nullable();
            $t->decimal('total_chw_kg', 18, 4)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('estado', 21)->nullable();
            $t->json('doc_distribucion')->nullable();
            $t->string('dim_unidad', 20)->nullable();
            $t->json('doc_pallet_control')->nullable();
            $t->dateTime('armado_en', 3)->nullable();
            $t->unsignedBigInteger('armado_por_id')->nullable()->index('ix_1jwkmbz');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_vuelos');
        ProteccionTransiciones::aplicar('av_vuelos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_vuelos_notas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0homes3');
            $t->string('texto', 120)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_vuelos_notas');
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['av_tampa_cargo_facturas', 'av_vuelo_awbs', 'av_vuelo_awbs_scr_certificados', 'av_vuelo_awbs_doc_extra_archivos', 'av_vuelos', 'av_vuelos_notas']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
