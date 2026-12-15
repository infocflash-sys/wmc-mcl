<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Aereo - nucleo operativo" (11 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('aereo_awb_almacen_notas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1d8m48s');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->dateTime('forzado_en', 3)->nullable();
            $t->unsignedBigInteger('forzado_por_id')->nullable()->index('ix_1sjsqc7');
            $t->boolean('entrega_forzada')->nullable();
            $t->unsignedBigInteger('awb_id')->nullable()->index('ix_0tcio9m');
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('actualizado_por', 44)->nullable();
            $t->string('nota', 100)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_awb_almacen_notas');
        ProteccionTransiciones::aplicar('aereo_awb_almacen_notas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_awb_almacen_notas_historial', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_12rjpl8');
            $t->string('accion', 21)->nullable();
            $t->unsignedBigInteger('por_id')->nullable()->index('ix_08n3fmr');
            $t->dateTime('en', 3)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_awb_almacen_notas_historial');

        Schema::create('aereo_awb_entrega_estado', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0ud8klw');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->dateTime('forzado_en', 3)->nullable();
            $t->string('forzado_por', 43)->nullable();
            $t->string('motivo_hueco', 58)->nullable();
            $t->boolean('entrega_forzada')->nullable();
            $t->unsignedBigInteger('awb_id')->nullable()->index('ix_0nlrss2');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_awb_entrega_estado');
        ProteccionTransiciones::aplicar('aereo_awb_entrega_estado', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_awb_entrega_estado_historial', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1vf138k');
            $t->string('accion', 21)->nullable();
            $t->string('por', 43)->nullable();
            $t->dateTime('en', 3)->nullable();
            $t->string('motivo', 58)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_awb_entrega_estado_historial');

        Schema::create('aereo_bookings_firebase', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_19iig4u');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('registro_principal_id')->nullable()->index('ix_0t6dn0y')->comment('fila de aereo_bookings que corresponde a este documento');
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_1265309')->comment('referencia parcial (100 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->string('vuelo_numero', 37)->nullable();
            $t->string('aerolinea', 95)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_192jn9c');
            $t->string('cliente_nombre', 32)->nullable()->comment('dato personal');
            $t->string('agente_nombre', 20)->nullable()->comment('dato personal');
            $t->string('estado', 20)->nullable();
            $t->string('creado_por', 45)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->integer('change_cantidad')->nullable();
            $t->boolean('modificado_seen')->nullable();
            $t->string('destino_id', 23)->nullable();
            $t->string('awb_2nd_leg', 22)->nullable();
            $t->double('peso')->nullable();
            $t->decimal('cobrable_peso', 18, 4)->nullable();
            $t->string('uld_tipo', 56)->nullable();
            $t->boolean('bateria')->nullable();
            $t->boolean('ddgg')->nullable();
            $t->string('almacen_estado', 20)->nullable();
            $t->boolean('is_ref_linea')->nullable();
            $t->dateTime('ready_for_retiro', 3)->nullable();
            $t->string('awb_1st_leg', 22)->nullable();
            $t->string('linea_numero', 24)->nullable();
            $t->json('seguimiento_refs')->nullable();
            $t->string('retiro_desde', 38)->nullable();
            $t->dateTime('ultimo_dia_free', 3)->nullable();
            $t->string('hold', 190)->nullable();
            $t->integer('slacs')->nullable();
            $t->string('booking_tipo', 20)->nullable();
            $t->integer('screening_piezas_total')->nullable();
            $t->string('screening_estado', 20)->nullable();
            $t->json('screening_events')->nullable();
            $t->integer('piezas')->nullable();
            $t->json('awb_numbers_normalized')->nullable();
            $t->boolean('on_hand')->nullable();
            $t->json('documentos')->nullable();
            $t->json('awb_lineas')->nullable();
            $t->string('mawb_numero', 22)->nullable();
            $t->string('actualizado_por', 43)->nullable()->comment('dato personal');
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->json('hoja_trace')->nullable();
            $t->double('verified_chw')->nullable();
            $t->string('pos', 20)->nullable();
            $t->string('transport_empresa', 27)->nullable();
            $t->json('transport_edited_fields')->nullable();
            $t->string('uld_aerolinea', 27)->nullable();
            $t->boolean('retiro_requested')->nullable();
            $t->json('doc_screening_certificado')->nullable();
            $t->string('screening_details_mawb', 22)->nullable();
            $t->string('screening_details_awb', 22)->nullable();
            $t->date('screening_details_fecha')->nullable();
            $t->string('screening_details_hora', 20)->nullable();
            $t->string('screening_details_phantom_screener', 93)->nullable();
            $t->string('screening_details_mcl_representante', 28)->nullable();
            $t->string('screening_details_uld', 60)->nullable();
            $t->integer('screening_details_piezas')->nullable();
            $t->boolean('despachado')->nullable();
            $t->string('despachado_por', 45)->nullable()->comment('dato personal');
            $t->dateTime('despachado_en', 3)->nullable();
            $t->dateTime('drop_off_hora', 3)->nullable();
            $t->string('split_desde', 22)->nullable();
            $t->boolean('split')->nullable();
            $t->json('iac_awb')->nullable();
            $t->dateTime('verified_chw_en', 3)->nullable();
            $t->string('embarcador_nombre', 97)->nullable()->comment('dato personal');
            $t->string('consignatario_nombre', 81)->nullable()->comment('dato personal');
            $t->string('loc_bond', 20)->nullable();
            $t->json('retiro_pedido_docs')->nullable();
            $t->string('retiro_pedido_notas', 39)->nullable();
            $t->boolean('retiro_docs_subido')->nullable();
            $t->dateTime('retiro_pedido_creado_en', 3)->nullable();
            $t->string('retiro_pedido_contacto', 27)->nullable()->comment('dato personal');
            $t->string('retiro_pedido_telefono', 190)->nullable();
            $t->date('retiro_pedido_ldf')->nullable();
            $t->date('retiro_pedido_ready_fecha')->nullable();
            $t->string('retiro_pedido_aerolinea', 53)->nullable();
            $t->string('retiro_pedido_desde', 42)->nullable();
            $t->dateTime('offload_en', 3)->nullable();
            $t->boolean('has_offload')->nullable();
            $t->unsignedBigInteger('released_por_id')->nullable()->index('ix_171e60z');
            $t->string('released_en', 190)->nullable();
            $t->boolean('released')->nullable();
            $t->boolean('retiro_pedido_processed')->nullable();
            $t->string('retiro_pedido_hasta', 20)->nullable();
            $t->string('cargo_tipo_excepcion', 20)->nullable();
            $t->string('deliver_hasta', 20)->nullable();
            $t->boolean('transport_only_seen')->nullable();
            $t->string('servicio_tipo', 26)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_bookings_firebase');
        ProteccionTransiciones::aplicar('aereo_bookings_firebase', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_bookings_firebase_change_bitacora', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_05yipfd');
            $t->dateTime('en', 3)->nullable();
            $t->string('por', 43)->nullable()->comment('dato personal');
            $t->json('cambios')->nullable();
            $t->dateTime('changed_en', 3)->nullable();
            $t->string('changed_por', 44)->nullable()->comment('dato personal');
            $t->string('change_tipo', 29)->nullable();
            $t->json('fields_changed')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_bookings_firebase_change_bitacora');

        Schema::create('aereo_bookings_firebase_cut_pallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1731z0v');
            $t->string('pallet_no', 20)->nullable();
            $t->integer('piezas')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_bookings_firebase_cut_pallets');

        Schema::create('aereo_bookings_firebase_auditoria_bitacora', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0l33ow7');
            $t->string('action', 23)->nullable();
            $t->string('detail', 72)->nullable();
            $t->string('usuario', 40)->nullable()->comment('dato personal');
            $t->dateTime('en', 3)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_bookings_firebase_auditoria_bitacora');

        Schema::create('aereo_bultos_firebase', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_19b8p8n');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('registro_principal_id')->nullable()->index('ix_0hmzamz')->comment('fila de aereo_bultos que corresponde a este documento');
            $t->unsignedBigInteger('doc_recepcion_id')->nullable()->index('ix_0lnpufc')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('doc_recepcion_id_origen', 80)->nullable();
            $t->string('awb_numero', 22)->nullable();
            $t->string('almacen_numero', 20)->nullable();
            $t->integer('pieza_numero')->nullable();
            $t->double('peso_kg')->nullable();
            $t->double('largo_cm')->nullable();
            $t->double('ancho_cm')->nullable();
            $t->double('alto_cm')->nullable();
            $t->double('vol_peso_kg')->nullable();
            $t->string('embalaje_tipo', 20)->nullable();
            $t->string('condicion', 20)->nullable();
            $t->string('notas', 32)->nullable();
            $t->string('codigo_barras', 26)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 47)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('uld_id')->nullable()->index('ix_0i438iw');
            $t->string('awb_1st_leg', 22)->nullable();
            $t->string('dist_comentario', 35)->nullable();
            $t->string('awb_corregida_de', 22)->nullable();
            $t->dateTime('awb_corregida_en', 3)->nullable();
            $t->unsignedBigInteger('awb_corregida_por_id')->nullable()->index('ix_0rtvyjy');
            $t->dateTime('reparado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_bultos_firebase');
        ProteccionTransiciones::aplicar('aereo_bultos_firebase', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_destinos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_17aawrf');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('code', 20)->nullable();
            $t->string('nombre', 20)->nullable()->comment('dato personal');
            $t->boolean('activo')->nullable();
            $t->integer('sort_orden')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_destinos');
        ProteccionTransiciones::aplicar('aereo_destinos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_embarcadores_consignatarios', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0ym07f3');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('tipo', 20)->nullable();
            $t->string('cliente_nombre', 32)->nullable()->comment('dato personal');
            $t->text('full_nombre')->nullable()->comment('dato personal');
            $t->string('short_nombre', 63)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_embarcadores_consignatarios');
        ProteccionTransiciones::aplicar('aereo_embarcadores_consignatarios', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['aereo_awb_almacen_notas', 'aereo_awb_almacen_notas_historial', 'aereo_awb_entrega_estado', 'aereo_awb_entrega_estado_historial', 'aereo_bookings_firebase', 'aereo_bookings_firebase_change_bitacora', 'aereo_bookings_firebase_cut_pallets', 'aereo_bookings_firebase_auditoria_bitacora', 'aereo_bultos_firebase', 'aereo_destinos', 'aereo_embarcadores_consignatarios']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
