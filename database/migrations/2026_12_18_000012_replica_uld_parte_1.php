<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Armado de ULD" (8 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('uld_armado_ulds', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0cxa7lu');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0450979')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->string('uld_numero', 20)->nullable();
            $t->string('conf', 20)->nullable();
            $t->string('tipo', 20)->nullable();
            $t->integer('max_peso_kg')->nullable();
            $t->integer('tara_kg')->nullable();
            $t->string('destino', 22)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 48)->nullable()->comment('dato personal');
            $t->json('awb_numbers')->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('notas', 41)->nullable();
            $t->dateTime('gross_peso_manual_en', 3)->nullable();
            $t->string('gross_peso_manual_por', 45)->nullable()->comment('dato personal');
            $t->integer('gross_peso_manual')->nullable();
            $t->integer('av_total_piezas')->nullable();
            $t->decimal('av_total_peso_kg', 18, 4)->nullable();
            $t->unsignedBigInteger('av_fuente_vuelo_id')->nullable()->index('ix_1e941jf');
            $t->string('av_fuente_vuelo_numero', 20)->nullable();
            $t->dateTime('av_fuente_vuelo_etd', 3)->nullable();
            $t->unsignedBigInteger('av_fuente_pallet_tag_id')->nullable()->index('ix_1ygydoj')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('av_fuente_pallet_tag_id_origen', 80)->nullable();
            $t->dateTime('av_imported_en', 3)->nullable();
            $t->string('av_imported_por', 44)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('uld_armado_ulds');
        ProteccionTransiciones::aplicar('uld_armado_ulds', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('uld_armado_ulds_av_lineas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1hhzb21');
            $t->string('awb_numero', 22)->nullable();
            $t->integer('piezas')->nullable();
            $t->double('peso_kg')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('uld_armado_ulds_av_lineas');

        Schema::create('uld_kpi_posiciones', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_19diq2a');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('uld_id')->nullable()->index('ix_1wo8h99');
            $t->string('uld_numero', 20)->nullable();
            $t->dateTime('uld_creado_en', 3)->nullable();
            $t->string('tipo_elemento', 20)->nullable();
            $t->string('md_ld', 20)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_1v8uhet');
            $t->string('vuelo_numero', 20)->nullable();
            $t->string('aerolinea', 95)->nullable();
            $t->string('destino', 20)->nullable();
            $t->string('tipo_vuelo', 20)->nullable();
            $t->dateTime('fecha_vuelo', 3)->nullable();
            $t->double('kilos_gross')->nullable();
            $t->double('kilos_chw')->nullable();
            $t->boolean('importado_av')->nullable();
            $t->integer('cant_awbs')->nullable();
            $t->integer('cant_piezas')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0r437q4');
            $t->string('cliente_nombre', 29)->nullable()->comment('dato personal');
            $t->string('h', 26)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('uld_kpi_posiciones');
        ProteccionTransiciones::aplicar('uld_kpi_posiciones', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('uld_kpi_posiciones_guias', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_17sf53o');
            $t->string('awb', 22)->nullable();
            $t->double('kg_gross')->nullable();
            $t->double('kg_chw')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('uld_kpi_posiciones_guias');

        Schema::create('uld_manual_entries', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1eb0wvk');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('cliente_nombre', 28)->nullable()->comment('dato personal');
            $t->string('uld_aerolinea', 39)->nullable();
            $t->string('awb', 22)->nullable();
            $t->string('uld_code', 22)->nullable();
            $t->string('creado_por', 45)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('uld_manual_entries');
        ProteccionTransiciones::aplicar('uld_manual_entries', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('uld_return_documentos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1dfvwjl');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('recibido_por', 27)->nullable()->comment('dato personal');
            $t->string('remarks', 29)->nullable();
            $t->string('aerolinea', 44)->nullable();
            $t->json('clientes')->nullable();
            $t->dateTime('fecha', 3)->nullable();
            $t->json('uld_codes')->nullable();
            $t->integer('uld_cantidad')->nullable();
            $t->integer('printed_cantidad')->nullable();
            $t->text('pdf_url')->nullable();
            $t->string('pdf_nombre_archivo', 57)->nullable()->comment('dato personal');
            $t->string('almacenaje_path', 78)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 45)->nullable()->comment('dato personal');
            $t->integer('version')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('uld_return_documentos');
        ProteccionTransiciones::aplicar('uld_return_documentos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('uld_returns', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_14ftun2');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->text('proof_url')->nullable();
            $t->json('uld_codes')->nullable();
            $t->string('notas', 26)->nullable();
            $t->string('proof_nombre_archivo', 61)->nullable()->comment('dato personal');
            $t->json('pdf_all_codes')->nullable();
            $t->dateTime('returned_en', 3)->nullable();
            $t->string('returned_por', 20)->nullable()->comment('dato personal');
            $t->dateTime('subido_en', 3)->nullable();
            $t->integer('declared_total')->nullable();
            $t->string('declared_total_origen_fuente', 56)->nullable();
            $t->dateTime('declared_total_origen_fecha', 3)->nullable();
            $t->unsignedBigInteger('declared_total_origen_por_id')->nullable()->index('ix_0ypspyw');
            $t->json('correccion_auditoria')->nullable();
            $t->string('returned_en_fuente', 20)->nullable();
            $t->string('returned_en_ocr', 190)->nullable();
            $t->integer('filas_en_papel')->nullable();
            $t->integer('diferencia_contra_papel')->nullable();
            $t->json('lineas_manuales')->nullable();
            $t->string('orphan_clientes_pmc784235y', 20)->nullable();
            $t->string('orphan_clientes_pmc324425y', 20)->nullable();
            $t->string('orphan_clientes_pmc234145y', 20)->nullable();
            $t->string('orphan_clientes_pmc27391ff', 20)->nullable();
            $t->string('orphan_clientes_pmc155185y', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('uld_returns');
        ProteccionTransiciones::aplicar('uld_returns', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('uld_tipos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1ejl2za');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('conf', 20)->nullable();
            $t->string('tipo', 20)->nullable();
            $t->integer('max_peso_kg')->nullable();
            $t->integer('tara_kg')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->integer('pivots_latam')->nullable();
            $t->integer('pivots_avianca')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('uld_tipos');
        ProteccionTransiciones::aplicar('uld_tipos', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['uld_armado_ulds', 'uld_armado_ulds_av_lineas', 'uld_kpi_posiciones', 'uld_kpi_posiciones_guias', 'uld_manual_entries', 'uld_return_documentos', 'uld_returns', 'uld_tipos']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
