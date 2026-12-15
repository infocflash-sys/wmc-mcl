<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Mantenimiento y auditoria" (14 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('mant_agente_estado', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0ho5n3b');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->integer('inconsistency_cantidad')->nullable();
            $t->string('ultimo_estado', 20)->nullable();
            $t->integer('orphan_cantidad')->nullable();
            $t->integer('checks_summary_critical')->nullable();
            $t->integer('checks_summary_aviso')->nullable();
            $t->integer('checks_summary_ok')->nullable();
            $t->integer('mismatch_cantidad')->nullable();
            $t->dateTime('actualizado_en_ts', 3)->nullable();
            $t->dateTime('ultimo_corrida', 3)->nullable();
            $t->json('baselines')->nullable();
            $t->json('completado_tasks')->nullable();
            $t->dateTime('f6_completado_en', 3)->nullable();
            $t->string('ultimo_task', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_agente_estado');
        ProteccionTransiciones::aplicar('mant_agente_estado', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('mant_almacen_reassign_bitacora', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_059oi8i');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->integer('doc_recepciones_moved')->nullable();
            $t->integer('ulds_moved')->nullable();
            $t->integer('piezas_unassigned')->nullable();
            $t->integer('bookings')->nullable();
            $t->json('booking_ids')->nullable();
            $t->unsignedBigInteger('new_vuelo_id')->nullable()->index('ix_08uel8m')->comment('referencia parcial (83 % de los ids existe)');
            $t->string('new_vuelo_id_origen', 80)->nullable();
            $t->string('called_por', 33)->nullable()->comment('dato personal');
            $t->boolean('is_mcl')->nullable();
            $t->dateTime('creado_en_ts', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_almacen_reassign_bitacora');
        ProteccionTransiciones::aplicar('mant_almacen_reassign_bitacora', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('mant_crosscheck_informes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1nrylsc');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_11ebahu');
            $t->string('cliente_nombre', 22)->nullable()->comment('dato personal');
            $t->string('mes', 20)->nullable();
            $t->dateTime('corrida_en', 3)->nullable();
            $t->integer('total_in_hoja')->nullable();
            $t->integer('total_excluded_etd')->nullable();
            $t->integer('total_analyzed')->nullable();
            $t->integer('total_invoiced')->nullable();
            $t->integer('total_facturacion_no_factura')->nullable();
            $t->integer('total_no_facturacion')->nullable();
            $t->integer('total_vuelo_mismatch')->nullable();
            $t->integer('total_awb_mismatch')->nullable();
            $t->json('awb_mismatches')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_crosscheck_informes');
        ProteccionTransiciones::aplicar('mant_crosscheck_informes', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('mant_crosscheck_informes_no_facturacion', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1t1hdz4');
            $t->string('vuelo', 23)->nullable();
            $t->string('awb1st', 25)->nullable();
            $t->string('awb2nd', 22)->nullable();
            $t->string('uld', 20)->nullable();
            $t->integer('pcs')->nullable();
            $t->integer('cw')->nullable();
            $t->string('pickupfrom', 20)->nullable();
            $t->string('deliverto', 20)->nullable();
            $t->string('dest', 20)->nullable();
            $t->string('etd', 190)->nullable();
            $t->string('cutoff', 190)->nullable();
            $t->string('onhanddate', 28)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_crosscheck_informes_no_facturacion');

        Schema::create('mant_crosscheck_informes_facturacion_no_factura', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_17weu3t');
            $t->string('vuelo', 20)->nullable();
            $t->string('awb1st', 22)->nullable();
            $t->string('awb2nd', 22)->nullable();
            $t->string('uld', 20)->nullable();
            $t->integer('pcs')->nullable();
            $t->double('cw')->nullable();
            $t->string('pickupfrom', 20)->nullable();
            $t->string('deliverto', 42)->nullable();
            $t->string('dest', 20)->nullable();
            $t->string('etd', 190)->nullable();
            $t->string('cutoff', 190)->nullable();
            $t->string('onhanddate', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_crosscheck_informes_facturacion_no_factura');

        Schema::create('mant_crosscheck_informes_vuelo_mismatches', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0i6ik6j');
            $t->string('awb1st', 22)->nullable();
            $t->string('awb2nd', 22)->nullable();
            $t->string('sheetflight', 20)->nullable();
            $t->string('invoiceflight', 21)->nullable();
            $t->unsignedBigInteger('invoiceid_id')->nullable()->index('ix_170no8l');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_crosscheck_informes_vuelo_mismatches');

        Schema::create('mant_deletion_bitacora', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1ubr286');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('collection', 36)->nullable();
            $t->string('documento_id', 30)->nullable()->comment('dato personal');
            $t->json('data')->nullable();
            $t->dateTime('borrado_en_ts', 3)->nullable();
            $t->string('tipo', 35)->nullable();
            $t->string('uid', 38)->nullable();
            $t->string('correo', 47)->nullable()->comment('dato personal');
            $t->string('proveedores', 58)->nullable();
            $t->string('ultimo_login', 39)->nullable();
            $t->json('usuario_roles')->nullable();
            $t->string('motivo', 175)->nullable();
            $t->unsignedBigInteger('por_id')->nullable()->index('ix_1h5aqc9');
            $t->dateTime('cuando', 3)->nullable();
            $t->string('coleccion', 28)->nullable();
            $t->integer('cantidad')->nullable();
            $t->decimal('monto_total', 18, 4)->nullable();
            $t->string('called_por', 45)->nullable()->comment('dato personal');
            $t->boolean('is_mcl')->nullable();
            $t->json('creado_en')->nullable();
            $t->unsignedBigInteger('booking_id')->nullable()->index('ix_0wqdqgt')->comment('referencia parcial (0 % de los ids existe)');
            $t->string('booking_id_origen', 80)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0yg9wnl');
            $t->json('guias')->nullable();
            $t->json('booking')->nullable();
            $t->string('doc_id', 30)->nullable();
            $t->json('instantanea')->nullable();
            $t->integer('piezas_cargadas')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_deletion_bitacora');
        ProteccionTransiciones::aplicar('mant_deletion_bitacora', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('mant_deletion_bitacora_cargos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1fwz6n6');
            $t->string('origen_id', 30)->nullable();
            $t->string('so_numero', 24)->nullable();
            $t->unsignedBigInteger('so_id')->nullable()->index('ix_01kuly4')->comment('referencia parcial (0 % de los ids existe)');
            $t->string('so_id_origen', 80)->nullable();
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->string('descripcion', 100)->nullable();
            $t->decimal('monto', 18, 4)->nullable();
            $t->string('estado', 21)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_deletion_bitacora_cargos');

        Schema::create('mant_deletion_bitacora_no_tocados_por_est_qm8zam', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1syn94k');
            $t->unsignedBigInteger('id_id')->nullable()->index('ix_0moqcu3');
            $t->string('factura_numero', 21)->nullable();
            $t->integer('monto')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_deletion_bitacora_no_tocados_por_est_qm8zam');

        Schema::create('mant_metricas_diario', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1mpwj7h');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('agente_id', 20)->nullable();
            $t->date('fecha')->nullable();
            $t->json('metricas')->nullable();
            $t->text('summary')->nullable();
            $t->dateTime('creado_en_ts', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_metricas_diario');
        ProteccionTransiciones::aplicar('mant_metricas_diario', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('mant_metricas_diario_metricas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1sfmd8k');
            $t->string('nombre', 41)->nullable()->comment('dato personal');
            $t->string('value', 190)->nullable();
            $t->string('estado', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_metricas_diario_metricas');

        Schema::create('mant_respaldo_documentos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0rwhvxu');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->text('motivo')->nullable();
            $t->unsignedBigInteger('booking_id')->nullable()->index('ix_103p2kp')->comment('referencia parcial (0 % de los ids existe)');
            $t->string('booking_id_origen', 80)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_1bt2aed')->comment('referencia parcial (0 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->string('vuelo_numero', 20)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0pvrfx8');
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->dateTime('tomado_en', 3)->nullable();
            $t->unsignedBigInteger('tomado_por_id')->nullable()->index('ix_04con7y');
            $t->integer('documentos_restaurados')->nullable();
            $t->boolean('restaurado')->nullable();
            $t->dateTime('restaurado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_respaldo_documentos');
        ProteccionTransiciones::aplicar('mant_respaldo_documentos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('mant_respaldo_documentos_guias', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1ts89hw');
            $t->string('awb_numero', 22)->nullable();
            $t->string('awb_2nd_leg', 22)->nullable();
            $t->string('mawb', 22)->nullable();
            $t->json('documentos')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_respaldo_documentos_guias');

        Schema::create('mant_respaldo_documentos_destinos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0fb8lwg');
            $t->string('booking', 30)->nullable();
            $t->string('mawb', 22)->nullable();
            $t->string('guia', 22)->nullable();
            $t->integer('docs')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_respaldo_documentos_destinos');
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['mant_agente_estado', 'mant_almacen_reassign_bitacora', 'mant_crosscheck_informes', 'mant_crosscheck_informes_no_facturacion', 'mant_crosscheck_informes_facturacion_no_factura', 'mant_crosscheck_informes_vuelo_mismatches', 'mant_deletion_bitacora', 'mant_deletion_bitacora_cargos', 'mant_deletion_bitacora_no_tocados_por_est_qm8zam', 'mant_metricas_diario', 'mant_metricas_diario_metricas', 'mant_respaldo_documentos', 'mant_respaldo_documentos_guias', 'mant_respaldo_documentos_destinos']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
