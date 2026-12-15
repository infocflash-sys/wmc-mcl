<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Almacen y contenedores" (7 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('almacen_inventory_documentos_archive', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1cmfm3s');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->boolean('br_locked')->nullable();
            $t->string('ultimo_modificado_por', 47)->nullable()->comment('dato personal');
            $t->string('check_dreb', 20)->nullable();
            $t->json('ultimo_modificado_en')->nullable();
            $t->string('tarifario', 20)->nullable();
            $t->boolean('tarifario_locked')->nullable();
            $t->string('check_co', 20)->nullable();
            $t->string('check_inv', 20)->nullable();
            $t->string('cliente_nombre', 31)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('id_id')->nullable()->index('ix_1mbygk7');
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_1paxedi');
            $t->string('proveedor', 52)->nullable();
            $t->string('check_7512', 20)->nullable();
            $t->string('wr_numero', 22)->nullable();
            $t->decimal('total_cbm', 18, 4)->nullable();
            $t->integer('total_piezas')->nullable();
            $t->decimal('total_kg', 18, 4)->nullable();
            $t->string('cargo_tipo', 20)->nullable();
            $t->unsignedBigInteger('wr_id')->nullable()->index('ix_1mzb7rz');
            $t->string('br', 20)->nullable();
            $t->string('country', 20)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('check_sli', 20)->nullable();
            $t->string('check_pl', 20)->nullable();
            $t->string('check_mc', 20)->nullable();
            $t->string('po_numero', 36)->nullable();
            $t->dateTime('archived_en', 3)->nullable();
            $t->string('archived_motivo', 35)->nullable();
            $t->unsignedBigInteger('original_doc_id')->nullable()->index('ix_092w4hg');
            $t->unsignedBigInteger('merged_into_doc_id')->nullable()->index('ix_0vi4qky');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_inventory_documentos_archive');
        ProteccionTransiciones::aplicar('almacen_inventory_documentos_archive', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_inventory_documentos_archive_archivos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0san4nw');
            $t->text('url')->nullable();
            $t->string('almacenaje_path', 165)->nullable();
            $t->string('subido_por', 47)->nullable()->comment('dato personal');
            $t->string('subido_en', 190)->nullable();
            $t->string('nombre_archivo', 112)->nullable()->comment('dato personal');
            $t->string('origen_id', 40)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_inventory_documentos_archive_archivos');

        Schema::create('almacen_inventory_documentos_archive_comentarios', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_117ftvj');
            $t->unsignedBigInteger('usuario_id')->nullable()->index('ix_05bvh6j')->comment('referencia parcial (92 % de los ids existe)');
            $t->string('usuario_id_origen', 80)->nullable();
            $t->boolean('borrado')->nullable();
            $t->string('usuario_nombre', 47)->nullable()->comment('dato personal');
            $t->json('creado_en')->nullable();
            $t->string('origen_id', 34)->nullable();
            $t->string('texto', 61)->nullable();
            $t->string('creado_por', 40)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_inventory_documentos_archive_comentarios');

        Schema::create('almacen_recibos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_07fkxm8');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('wr_numero', 22)->nullable();
            $t->string('empresa_nombre', 52)->nullable()->comment('dato personal');
            $t->string('po_numero', 36)->nullable();
            $t->string('hasta_port', 20)->nullable();
            $t->string('chofer_nombre', 39)->nullable()->comment('dato personal');
            $t->string('chofer_license', 34)->nullable()->comment('dato personal');
            $t->integer('declared_piezas')->nullable();
            $t->string('observaciones', 119)->nullable();
            $t->string('cargo_tipo', 20)->nullable();
            $t->string('notify_hasta', 36)->nullable();
            $t->string('cliente_id', 30)->nullable();
            $t->string('cliente_nombre', 40)->nullable()->comment('dato personal');
            $t->string('consignatario_nombre', 47)->nullable()->comment('dato personal');
            $t->string('consignatario_id', 190)->nullable();
            $t->string('desde_port', 20)->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('fuente', 28)->nullable();
            $t->unsignedBigInteger('so_id')->nullable()->index('ix_135qi4e')->comment('referencia parcial (72 % de los ids existe)');
            $t->string('so_id_origen', 80)->nullable();
            $t->string('so_numero', 24)->nullable();
            $t->string('awb_numero', 100)->nullable();
            $t->string('counter_estado', 20)->nullable();
            $t->string('physical_estado', 20)->nullable();
            $t->string('physical_por', 38)->nullable()->comment('dato personal');
            $t->string('counter_por', 38)->nullable()->comment('dato personal');
            $t->integer('total_cantidad')->nullable();
            $t->decimal('total_cbm', 18, 4)->nullable();
            $t->decimal('total_peso_kg', 18, 4)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->boolean('has_sku_lineas')->nullable();
            $t->boolean('subido_hasta_cliente')->nullable();
            $t->string('contenedor_numero', 27)->nullable();
            $t->string('despacho_booking_numero', 28)->nullable();
            $t->dateTime('despachado_en', 3)->nullable();
            $t->string('despacho_estado', 20)->nullable();
            $t->string('despacho_seal_numero', 21)->nullable();
            $t->string('despacho_chofer_nombre', 43)->nullable()->comment('dato personal');
            $t->integer('foto_cantidad')->nullable();
            $t->mediumText('chofer_license_foto_url')->nullable()->comment('dato personal');
            $t->string('consignatario_nombre_2', 47)->nullable()->comment('dato personal');
            $t->json('po_numbers_normalized')->nullable();
            $t->string('origen', 24)->nullable();
            $t->string('lifecycle_estado', 20)->nullable();
            $t->json('declared')->nullable();
            $t->boolean('declared_locked')->nullable();
            $t->json('fulfills_prealerts')->nullable();
            $t->string('recibido_in_wr_id', 190)->nullable();
            $t->string('llegada_split_of', 190)->nullable();
            $t->dateTime('booked_en', 3)->nullable();
            $t->unsignedBigInteger('booked_por_id')->nullable()->index('ix_11yvkvs');
            $t->string('booked_por_correo', 39)->nullable()->comment('dato personal');
            $t->double('declared_peso_kg')->nullable();
            $t->dateTime('cancelled_en', 3)->nullable();
            $t->string('cancel_motivo', 40)->nullable();
            $t->string('cancelled_por', 39)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('merged_into_id')->nullable()->index('ix_0z7tjod');
            $t->dateTime('merged_en', 3)->nullable();
            $t->string('merged_into_wr', 22)->nullable();
            $t->string('merged_por', 43)->nullable()->comment('dato personal');
            $t->json('merged_desde')->nullable();
            $t->string('embalaje_list_archivo_nombre', 102)->nullable()->comment('dato personal');
            $t->string('embalaje_list_almacenaje_path', 162)->nullable();
            $t->text('embalaje_list_archivo_url')->nullable();
            $t->dateTime('embalaje_list_subido_en', 3)->nullable();
            $t->string('embalaje_list_subido_por_correo', 45)->nullable()->comment('dato personal');
            $t->string('embalaje_list_subido_por_rol', 20)->nullable();
            $t->integer('embalaje_list_sku_cantidad')->nullable();
            $t->integer('embalaje_list_total_cantidad')->nullable();
            $t->integer('embalaje_list_header_row')->nullable();
            $t->integer('embalaje_list_recibido_col')->nullable();
            $t->string('embalaje_list_po_in_archivo', 20)->nullable();
            $t->string('despacho_bol_numero', 28)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_recibos');
        ProteccionTransiciones::aplicar('almacen_recibos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_skid_entregas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0egbixw');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_1s7bpxm');
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->date('fecha')->nullable();
            $t->integer('cantidad')->nullable();
            $t->string('remito', 20)->nullable();
            $t->string('nota', 20)->nullable();
            $t->string('creado_por', 45)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('origen_actualizado_por_id')->nullable()->index('ix_19jiv84');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_skid_entregas');
        ProteccionTransiciones::aplicar('almacen_skid_entregas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_skid_mensual', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1ye0zxw');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0y764be');
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->string('mes', 20)->nullable();
            $t->integer('skids')->nullable();
            $t->integer('ulds')->nullable();
            $t->dateTime('calculado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_skid_mensual');
        ProteccionTransiciones::aplicar('almacen_skid_mensual', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_tarifa_tarifario', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0ve6mqg');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('nombre', 45)->nullable()->comment('dato personal');
            $t->string('facturacion_event', 20)->nullable();
            $t->string('unidad', 24)->nullable();
            $t->integer('precio')->nullable();
            $t->string('moneda', 20)->nullable();
            $t->string('cargo_tipo', 20)->nullable();
            $t->boolean('activo')->nullable();
            $t->string('remarks', 80)->nullable();
            $t->integer('sort_orden')->nullable();
            $t->string('contenedor_tamano', 20)->nullable();
            $t->string('loading_tipo', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_tarifa_tarifario');
        ProteccionTransiciones::aplicar('almacen_tarifa_tarifario', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['almacen_inventory_documentos_archive', 'almacen_inventory_documentos_archive_archivos', 'almacen_inventory_documentos_archive_comentarios', 'almacen_recibos', 'almacen_skid_entregas', 'almacen_skid_mensual', 'almacen_tarifa_tarifario']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
