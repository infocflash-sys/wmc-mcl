<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Servicios de bodega" (9 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('bodega_inspeccion_bitacoras', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_122swdw');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('so_id')->nullable()->index('ix_10cc2ka')->comment('referencia parcial (78 % de los ids existe)');
            $t->string('so_id_origen', 80)->nullable();
            $t->string('so_numero', 24)->nullable();
            $t->string('servicio_item_id', 32)->nullable();
            $t->string('awb_numero', 22)->nullable();
            $t->string('method', 20)->nullable();
            $t->integer('piezas_inspected')->nullable();
            $t->integer('piezas_total')->nullable();
            $t->string('resultado', 20)->nullable();
            $t->string('inspector_nombre', 26)->nullable()->comment('dato personal');
            $t->string('inspector_correo', 47)->nullable()->comment('dato personal');
            $t->string('ccsf_numero', 20)->nullable();
            $t->dateTime('inspeccion_fecha', 3)->nullable();
            $t->string('notas', 20)->nullable();
            $t->json('foto_urls')->nullable();
            $t->json('doc_urls')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 47)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_inspeccion_bitacoras');
        ProteccionTransiciones::aplicar('bodega_inspeccion_bitacoras', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('bodega_ordenes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1x33jsk');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('so_numero', 24)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_18tjhi2');
            $t->string('cliente_nombre', 40)->nullable()->comment('dato personal');
            $t->string('awb_numero', 100)->nullable();
            $t->string('reference', 29)->nullable();
            $t->integer('declared_piezas')->nullable();
            $t->double('declared_peso')->nullable();
            $t->string('cargo_descripcion', 86)->nullable();
            $t->string('cargo_tipo', 20)->nullable();
            $t->string('cargo_modo', 20)->nullable();
            $t->string('notas', 100)->nullable();
            $t->unsignedBigInteger('wr_id')->nullable()->index('ix_12atlqb');
            $t->string('chofer_nombre', 39)->nullable()->comment('dato personal');
            $t->string('chofer_license', 28)->nullable()->comment('dato personal');
            $t->string('chofer_foto_url', 190)->nullable();
            $t->string('counter_agente', 47)->nullable();
            $t->dateTime('checked_in_en', 3)->nullable();
            $t->dateTime('recibido_en', 3)->nullable();
            $t->dateTime('billed_en', 3)->nullable();
            $t->string('creado_por', 47)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->dateTime('completado_en', 3)->nullable();
            $t->unsignedBigInteger('do_id')->nullable()->index('ix_12o14a5');
            $t->string('do_numero', 21)->nullable();
            $t->string('global_estado', 21)->nullable();
            $t->string('pod_receiver_id', 27)->nullable();
            $t->string('pod_foto_url', 190)->nullable();
            $t->dateTime('pod_en', 3)->nullable();
            $t->string('pod_notas', 47)->nullable();
            $t->string('pod_por', 45)->nullable()->comment('dato personal');
            $t->string('pod_receiver', 41)->nullable();
            $t->text('ccsf_url')->nullable();
            $t->boolean('transport_only')->nullable();
            $t->string('transport_tipo', 20)->nullable();
            $t->integer('bup_cantidad')->nullable();
            $t->json('uld_numbers')->nullable();
            $t->string('retiro_desde', 49)->nullable();
            $t->string('deliver_hasta', 128)->nullable();
            $t->json('do_ids')->nullable();
            $t->string('borrado_por', 38)->nullable()->comment('dato personal');
            $t->dateTime('borrado_en', 3)->nullable();
            $t->dateTime('cerrado_en', 3)->nullable();
            $t->string('cerrado_por', 38)->nullable()->comment('dato personal');
            $t->json('extra_stops')->nullable();
            $t->boolean('tarifa_only')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_ordenes');
        ProteccionTransiciones::aplicar('bodega_ordenes', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('bodega_ordenes_servicio_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1nz94po');
            $t->string('cantidad', 190)->nullable();
            $t->string('notas', 35)->nullable();
            $t->string('method', 20)->nullable();
            $t->string('informe_pdf_url', 190)->nullable();
            $t->string('estado', 21)->nullable();
            $t->string('deliver_hasta', 128)->nullable();
            $t->unsignedBigInteger('do_id')->nullable()->index('ix_0m3pxyt');
            $t->dateTime('started_en', 3)->nullable();
            $t->string('retiro_desde', 64)->nullable();
            $t->unsignedBigInteger('inspeccion_bitacora_id')->nullable()->index('ix_1fk72ix');
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_0gg94hj');
            $t->string('scheduled_en', 190)->nullable();
            $t->dateTime('completado_en', 3)->nullable();
            $t->string('certificado_url', 190)->nullable();
            $t->string('completado_por', 47)->nullable()->comment('dato personal');
            $t->string('tipo', 30)->nullable();
            $t->string('location', 44)->nullable();
            $t->string('origen_id', 32)->nullable();
            $t->string('do_numero', 21)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_ordenes_servicio_items');

        Schema::create('bodega_ordenes_documentos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1g4jlpk');
            $t->string('origen_id', 32)->nullable();
            $t->string('nombre_archivo', 97)->nullable()->comment('dato personal');
            $t->string('subido_por', 47)->nullable()->comment('dato personal');
            $t->string('almacenaje_path', 139)->nullable();
            $t->dateTime('subido_en', 3)->nullable();
            $t->text('url')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_ordenes_documentos');

        Schema::create('bodega_ordenes_cargo_lineas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1wr2x4w');
            $t->string('awb', 22)->nullable();
            $t->string('reference', 22)->nullable();
            $t->string('origen_id', 26)->nullable();
            $t->integer('peso_kg')->nullable();
            $t->string('nota', 21)->nullable();
            $t->integer('piezas')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_ordenes_cargo_lineas');

        Schema::create('bodega_ordenes_transport_servicios', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1uet0dm');
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_182yhoh');
            $t->string('nombre', 38)->nullable()->comment('dato personal');
            $t->integer('cantidad')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_ordenes_transport_servicios');

        Schema::create('bodega_ordenes_desarmado_awbs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0xblp5x');
            $t->string('awb_numero', 22)->nullable();
            $t->boolean('confirmed')->nullable();
            $t->integer('peso_kg')->nullable();
            $t->integer('recibido_peso_kg')->nullable();
            $t->integer('recibido_piezas')->nullable();
            $t->integer('piezas')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_ordenes_desarmado_awbs');

        Schema::create('bodega_ordenes_wr_servicios', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1p6v218');
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_08waorr');
            $t->string('nombre', 32)->nullable()->comment('dato personal');
            $t->integer('cantidad')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_ordenes_wr_servicios');

        Schema::create('bodega_tarifa_tarifario', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1ptn1nf');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('nombre', 41)->nullable()->comment('dato personal');
            $t->string('facturacion_event', 20)->nullable();
            $t->string('servicio_tipo', 27)->nullable();
            $t->string('cargo_modo', 20)->nullable();
            $t->string('unidad', 24)->nullable();
            $t->decimal('precio', 18, 4)->nullable();
            $t->string('moneda', 20)->nullable();
            $t->integer('minimo_cargo')->nullable();
            $t->integer('free_dias')->nullable();
            $t->integer('overage_precio')->nullable();
            $t->integer('cycle_dias')->nullable();
            $t->string('compare_unidad', 20)->nullable();
            $t->integer('compare_precio')->nullable();
            $t->string('compare_logic', 20)->nullable();
            $t->integer('extra_stop_recargo')->nullable();
            $t->boolean('activo')->nullable();
            $t->integer('sort_orden')->nullable();
            $t->string('remarks', 67)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_tarifa_tarifario');
        ProteccionTransiciones::aplicar('bodega_tarifa_tarifario', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['bodega_inspeccion_bitacoras', 'bodega_ordenes', 'bodega_ordenes_servicio_items', 'bodega_ordenes_documentos', 'bodega_ordenes_cargo_lineas', 'bodega_ordenes_transport_servicios', 'bodega_ordenes_desarmado_awbs', 'bodega_ordenes_wr_servicios', 'bodega_tarifa_tarifario']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
