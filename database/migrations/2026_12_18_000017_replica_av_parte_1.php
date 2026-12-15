<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Avianca / Tampa (vista aerolinea)" (11 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('av_almacen_recibos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_04u92vs');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0yduhxr')->comment('referencia parcial (83 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->unsignedBigInteger('awb_id')->nullable()->index('ix_0b2d0xq')->comment('referencia parcial (83 % de los ids existe)');
            $t->string('awb_id_origen', 80)->nullable();
            $t->string('awb_numero', 22)->nullable();
            $t->integer('wr_numero')->nullable();
            $t->string('origen', 20)->nullable();
            $t->string('destino', 20)->nullable();
            $t->text('doc_url')->nullable();
            $t->string('doc_nombre_archivo', 46)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('subido_por_id')->nullable()->index('ix_0o7lddq');
            $t->integer('total_peso_kg')->nullable();
            $t->integer('total_piezas')->nullable();
            $t->decimal('total_volumen', 18, 4)->nullable();
            $t->string('agente_nombre', 37)->nullable()->comment('dato personal');
            $t->string('wr_estado', 20)->nullable();
            $t->string('wr_fecha_hora', 27)->nullable();
            $t->string('ai_estado', 20)->nullable();
            $t->string('scale_numero', 20)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('wr_codigo_barras', 22)->nullable();
            $t->string('agente_code', 20)->nullable();
            $t->integer('totals_raw_piezas')->nullable();
            $t->string('totals_raw_volumen_f3', 20)->nullable();
            $t->decimal('totals_raw_total_volumen', 18, 4)->nullable();
            $t->integer('totals_raw_total_peso_kg')->nullable();
            $t->decimal('totals_raw_total_cargo', 18, 4)->nullable();
            $t->integer('totals_raw_unidades')->nullable();
            $t->unsignedBigInteger('confirmed_por_id')->nullable()->index('ix_1mqc2iz');
            $t->dateTime('confirmed_en', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_almacen_recibos');
        ProteccionTransiciones::aplicar('av_almacen_recibos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_almacen_recibos_lineas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_07phhaj');
            $t->integer('cantidad')->nullable();
            $t->string('embalaje_tipo', 21)->nullable();
            $t->integer('largo_in')->nullable();
            $t->integer('ancho_in')->nullable();
            $t->integer('alto_in')->nullable();
            $t->double('volumen_cbf')->nullable();
            $t->integer('peso_kg')->nullable();
            $t->integer('cargo')->nullable();
            $t->string('location', 20)->nullable();
            $t->string('ct', 20)->nullable();
            $t->string('remarks', 31)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_almacen_recibos_lineas');

        Schema::create('av_armado_ulds', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0mkrd9k');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_17ksif3')->comment('referencia parcial (71 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->string('uld_numero', 23)->nullable();
            $t->string('conf', 20)->nullable();
            $t->string('tipo', 20)->nullable();
            $t->integer('max_peso_kg')->nullable();
            $t->integer('tara_kg')->nullable();
            $t->string('destino', 20)->nullable();
            $t->string('notas', 25)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 44)->nullable()->comment('dato personal');
            $t->json('awb_numbers')->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('gross_peso_manual_en', 190)->nullable();
            $t->string('gross_peso_manual_por', 190)->nullable();
            $t->string('gross_peso_manual', 190)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_armado_ulds');
        ProteccionTransiciones::aplicar('av_armado_ulds', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_awb_bitacoras', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0x5r9p0');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0fglttv')->comment('referencia parcial (96 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->string('awb_numero', 176)->nullable();
            $t->string('event', 39)->nullable();
            $t->text('detail')->nullable();
            $t->string('usuario', 62)->nullable()->comment('dato personal');
            $t->dateTime('timestamp', 3)->nullable();
            $t->unsignedBigInteger('awb_id')->nullable()->index('ix_00njsoi')->comment('referencia parcial (94 % de los ids existe)');
            $t->string('awb_id_origen', 80)->nullable();
            $t->string('tipo', 27)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_awb_bitacoras');
        ProteccionTransiciones::aplicar('av_awb_bitacoras', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_config', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0qys86f');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->json('matrix')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_config');
        ProteccionTransiciones::aplicar('av_config', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_config_features', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_14062q7');
            $t->string('etiqueta', 37)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_config_features');

        Schema::create('av_entrega_ordenes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0jaryxk');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('do_numero', 20)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_121wqhb')->comment('referencia parcial (100 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->string('vuelo_numero', 27)->nullable();
            $t->dateTime('fecha', 3)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 45)->nullable()->comment('dato personal');
            $t->json('awb_numbers')->nullable();
            $t->json('uld_numbers')->nullable();
            $t->string('custody_method', 20)->nullable();
            $t->string('mcl_agente', 45)->nullable();
            $t->string('chofer_nombre', 29)->nullable()->comment('dato personal');
            $t->string('seal_numero', 21)->nullable();
            $t->string('trucking_empresa', 27)->nullable();
            $t->string('despachado_por', 44)->nullable()->comment('dato personal');
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->dateTime('despachado_en', 3)->nullable();
            $t->string('chofer_pin', 20)->nullable()->comment('dato personal');
            $t->string('estado', 20)->nullable();
            $t->unsignedBigInteger('seguimiento_id')->nullable()->index('ix_046bprn');
            $t->json('vuelo_ids')->nullable();
            $t->json('vuelo_numbers')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_entrega_ordenes');
        ProteccionTransiciones::aplicar('av_entrega_ordenes', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_facturacion_clientes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1lh1zds');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('nombre', 25)->nullable()->comment('dato personal');
            $t->boolean('activo')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('direccion', 54)->nullable()->comment('dato personal');
            $t->integer('ultimo_numero_externo')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_facturacion_clientes');
        ProteccionTransiciones::aplicar('av_facturacion_clientes', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_facturacion_config', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1dwzm4l');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('impuesto_id', 20)->nullable();
            $t->string('notification_correos', 168)->nullable()->comment('dato personal');
            $t->string('modo', 20)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('cliente_nombre', 26)->nullable()->comment('dato personal');
            $t->decimal('fija_tarifa', 18, 4)->nullable();
            $t->string('cliente_direccion', 51)->nullable()->comment('dato personal');
            $t->integer('pago_plazo_dias')->nullable();
            $t->string('actualizado_por', 20)->nullable()->comment('dato personal');
            $t->string('pago_plazo_etiqueta', 20)->nullable();
            $t->string('cuenta_numero', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_facturacion_config');
        ProteccionTransiciones::aplicar('av_facturacion_config', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_facturacion_config_contactos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_049374m');
            $t->string('correo', 38)->nullable()->comment('dato personal');
            $t->string('nombre', 39)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_facturacion_config_contactos');

        Schema::create('av_facturacion_config_brackets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1y7x0lt');
            $t->decimal('tarifa_per_kg', 18, 4)->nullable();
            $t->integer('min_kg')->nullable();
            $t->integer('max_kg')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_facturacion_config_brackets');
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['av_almacen_recibos', 'av_almacen_recibos_lineas', 'av_armado_ulds', 'av_awb_bitacoras', 'av_config', 'av_config_features', 'av_entrega_ordenes', 'av_facturacion_clientes', 'av_facturacion_config', 'av_facturacion_config_contactos', 'av_facturacion_config_brackets']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
