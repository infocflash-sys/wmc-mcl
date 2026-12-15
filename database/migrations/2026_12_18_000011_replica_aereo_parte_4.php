<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Aereo - nucleo operativo" (9 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('aereo_vuelos_firebase', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_12np0aq');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('registro_principal_id')->nullable()->index('ix_13mqcou')->comment('fila de aereo_vuelos que corresponde a este documento');
            $t->string('vuelo_fecha_hora', 190)->nullable();
            $t->string('aerolinea', 95)->nullable();
            $t->string('creado_por', 45)->nullable()->comment('dato personal');
            $t->string('estado', 20)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('cutoff_fecha_hora', 190)->nullable();
            $t->json('destinos')->nullable();
            $t->string('vuelo_numero', 37)->nullable();
            $t->boolean('booking_actualizado')->nullable();
            $t->string('vuelo_estado', 21)->nullable();
            $t->dateTime('despachado_en', 3)->nullable();
            $t->boolean('compartido')->nullable();
            $t->boolean('etd_confirmed')->nullable();
            $t->dateTime('armado_en', 3)->nullable();
            $t->string('armado_por', 48)->nullable()->comment('dato personal');
            $t->json('doc_pallet_control')->nullable();
            $t->json('doc_distribucion')->nullable();
            $t->boolean('was_modificado')->nullable();
            $t->string('aircraft_tipo', 20)->nullable();
            $t->string('reopened_por', 45)->nullable()->comment('dato personal');
            $t->dateTime('reopened_en', 3)->nullable();
            $t->json('doc_do_tsa_historial')->nullable();
            $t->dateTime('doc_do_tsa_subido_en', 3)->nullable();
            $t->string('doc_do_tsa_nombre_archivo', 36)->nullable()->comment('dato personal');
            $t->boolean('doc_do_tsa_modificado_seen')->nullable();
            $t->string('doc_do_tsa_subido_por', 40)->nullable()->comment('dato personal');
            $t->integer('doc_do_tsa_version')->nullable();
            $t->text('doc_do_tsa_url')->nullable();
            $t->string('vuelo_tipo', 23)->nullable();
            $t->text('doc_manifesto_url')->nullable();
            $t->string('doc_manifesto_nombre_archivo', 49)->nullable()->comment('dato personal');
            $t->integer('doc_manifesto_version')->nullable();
            $t->dateTime('doc_manifesto_subido_en', 3)->nullable();
            $t->string('doc_manifesto_subido_por', 40)->nullable()->comment('dato personal');
            $t->boolean('doc_manifesto_modificado_seen')->nullable();
            $t->json('doc_manifesto_historial')->nullable();
            $t->json('doc_import_awb_historial')->nullable();
            $t->string('doc_import_awb_nombre_archivo', 28)->nullable()->comment('dato personal');
            $t->integer('doc_import_awb_version')->nullable();
            $t->string('doc_import_awb_subido_por', 40)->nullable()->comment('dato personal');
            $t->text('doc_import_awb_url')->nullable();
            $t->dateTime('doc_import_awb_subido_en', 3)->nullable();
            $t->boolean('doc_import_awb_modificado_seen')->nullable();
            $t->boolean('desde_modification')->nullable();
            $t->boolean('vuelo_provisional')->nullable();
            $t->string('cliente_notas', 113)->nullable();
            $t->string('provisional_de', 20)->nullable();
            $t->string('handling_modo', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_vuelos_firebase');
        ProteccionTransiciones::aplicar('aereo_vuelos_firebase', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_vuelos_firebase_clientes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1z0pj7m');
            $t->unsignedBigInteger('id_id')->nullable()->index('ix_1qrgtjh');
            $t->string('nombre', 42)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_vuelos_firebase_clientes');

        Schema::create('aereo_vuelos_firebase_doc_do_tsa_archivos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_18q76to');
            $t->text('url')->nullable();
            $t->string('nombre_archivo', 84)->nullable()->comment('dato personal');
            $t->integer('version')->nullable();
            $t->dateTime('subido_en', 3)->nullable();
            $t->string('subido_por', 40)->nullable()->comment('dato personal');
            $t->boolean('modificado_seen')->nullable();
            $t->json('historial')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_vuelos_firebase_doc_do_tsa_archivos');

        Schema::create('aereo_vuelos_firebase_doc_manifesto_archivos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_02l4mgu');
            $t->text('url')->nullable();
            $t->string('nombre_archivo', 53)->nullable()->comment('dato personal');
            $t->integer('version')->nullable();
            $t->dateTime('subido_en', 3)->nullable();
            $t->string('subido_por', 40)->nullable()->comment('dato personal');
            $t->boolean('modificado_seen')->nullable();
            $t->json('historial')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_vuelos_firebase_doc_manifesto_archivos');

        Schema::create('aereo_vuelos_firebase_doc_distribucion_archivos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1kk7bqr');
            $t->text('url')->nullable();
            $t->string('nombre_archivo', 54)->nullable()->comment('dato personal');
            $t->integer('version')->nullable();
            $t->dateTime('subido_en', 3)->nullable();
            $t->string('subido_por', 45)->nullable()->comment('dato personal');
            $t->boolean('modificado_seen')->nullable();
            $t->json('historial')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_vuelos_firebase_doc_distribucion_archivos');

        Schema::create('aereo_vuelos_firebase_doc_import_awb_archivos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1fpnep4');
            $t->json('historial')->nullable();
            $t->string('nombre_archivo', 79)->nullable()->comment('dato personal');
            $t->integer('version')->nullable();
            $t->string('subido_por', 44)->nullable()->comment('dato personal');
            $t->text('url')->nullable();
            $t->dateTime('subido_en', 3)->nullable();
            $t->boolean('modificado_seen')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_vuelos_firebase_doc_import_awb_archivos');

        Schema::create('aereo_vuelos_firebase_vuelo_editado_de', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0xgwrwf');
            $t->string('vuelo_numero', 20)->nullable();
            $t->dateTime('vuelo_fecha_hora', 3)->nullable();
            $t->dateTime('en', 3)->nullable();
            $t->string('por', 25)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_vuelos_firebase_vuelo_editado_de');

        Schema::create('clientes_firebase', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_09vof6g');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('registro_principal_id')->nullable()->index('ix_12eetpg')->comment('fila de clientes que corresponde a este documento');
            $t->string('nombre', 32)->nullable()->comment('dato personal');
            $t->string('booking_tipo', 20)->nullable();
            $t->boolean('transportation_habilitado')->nullable();
            $t->boolean('activo')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('ccsssp_short_nombre', 35)->nullable()->comment('dato personal');
            $t->string('ccsssp_format', 20)->nullable();
            $t->string('ccsssp_logo_right_url', 83)->nullable();
            $t->string('ccsssp_telefono', 27)->nullable()->comment('dato personal');
            $t->string('ccsssp_correo', 43)->nullable()->comment('dato personal');
            $t->string('ccsssp_firma_url', 86)->nullable();
            $t->string('ccsssp_tsa_numero', 20)->nullable();
            $t->string('ccsssp_logo_url', 85)->nullable();
            $t->string('ccsssp_empresa_nombre', 35)->nullable()->comment('dato personal');
            $t->string('ccsssp_representante_nombre', 25)->nullable()->comment('dato personal');
            $t->string('ccsssp_direccion', 60)->nullable()->comment('dato personal');
            $t->string('iac_modo', 20)->nullable();
            $t->boolean('retiro_pedido_only')->nullable();
            $t->json('facturacion')->nullable();
            $t->json('notify_correos')->nullable();
            $t->boolean('bulk_docs_upload_habilitado')->nullable();
            $t->boolean('bulk_docs_precheck_high')->nullable();
            $t->boolean('bulk_docs_require_pdf')->nullable();
            $t->boolean('bulk_docs_excel_is_import_man')->nullable();
            $t->json('skids')->nullable();
            $t->boolean('uld_control_acceso')->nullable();
            $t->boolean('requires_agente')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('clientes_firebase');
        ProteccionTransiciones::aplicar('clientes_firebase', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('clientes_firebase_contactos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0i9nitn');
            $t->string('nombre', 38)->nullable()->comment('dato personal');
            $t->string('correo', 43)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('clientes_firebase_contactos');
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['aereo_vuelos_firebase', 'aereo_vuelos_firebase_clientes', 'aereo_vuelos_firebase_doc_do_tsa_archivos', 'aereo_vuelos_firebase_doc_manifesto_archivos', 'aereo_vuelos_firebase_doc_distribucion_archivos', 'aereo_vuelos_firebase_doc_import_awb_archivos', 'aereo_vuelos_firebase_vuelo_editado_de', 'clientes_firebase', 'clientes_firebase_contactos']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
