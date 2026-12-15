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
        Schema::create('bodega_cliente_tarifa_excepciones', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_02cadcj');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0g9ma4d');
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_0n40l60');
            $t->string('tarifa_nombre', 33)->nullable()->comment('dato personal');
            $t->decimal('precio', 18, 4)->nullable();
            $t->integer('minimo_cargo')->nullable();
            $t->boolean('activo')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_cliente_tarifa_excepciones');
        ProteccionTransiciones::aplicar('bodega_cliente_tarifa_excepciones', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('bodega_clientes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1j550xr');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('contacto_telefono', 23)->nullable()->comment('dato personal');
            $t->string('tipo', 20)->nullable();
            $t->string('facturacion_direccion', 57)->nullable()->comment('dato personal');
            $t->boolean('activo')->nullable();
            $t->string('notas', 26)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('empresa_legal_nombre', 57)->nullable()->comment('dato personal');
            $t->string('direccion', 57)->nullable()->comment('dato personal');
            $t->string('nombre', 57)->nullable()->comment('dato personal');
            $t->integer('pago_plazo_dias')->nullable();
            $t->string('impuesto_id', 22)->nullable();
            $t->string('contacto_correo', 52)->nullable()->comment('dato personal');
            $t->string('pago_plazo_etiqueta', 20)->nullable();
            $t->string('contacto_nombre', 31)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_clientes');
        ProteccionTransiciones::aplicar('bodega_clientes', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('bodega_clientes_correo_recipients', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0ifbdnl');
            $t->string('correo', 52)->nullable()->comment('dato personal');
            $t->string('nombre', 31)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_clientes_correo_recipients');

        Schema::create('bodega_entrega_ordenes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0qh43et');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('chofer_nombre', 29)->nullable()->comment('dato personal');
            $t->string('creado_por', 44)->nullable()->comment('dato personal');
            $t->string('custody_method', 24)->nullable();
            $t->string('trucking_empresa', 35)->nullable();
            $t->string('cliente_nombre', 31)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_14b71t7');
            $t->decimal('total_peso', 18, 4)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->integer('bup_cantidad')->nullable();
            $t->string('seal_numero', 21)->nullable();
            $t->string('do_numero', 21)->nullable();
            $t->string('mcl_agente', 23)->nullable();
            $t->string('chofer_id', 190)->nullable();
            $t->string('deliver_hasta', 41)->nullable();
            $t->string('chofer_pin', 20)->nullable()->comment('dato personal');
            $t->string('so_numero', 24)->nullable();
            $t->integer('total_piezas')->nullable();
            $t->string('transport_tipo', 20)->nullable();
            $t->string('retiro_desde', 49)->nullable();
            $t->json('uld_numbers')->nullable();
            $t->unsignedBigInteger('so_id')->nullable()->index('ix_186h8mj')->comment('referencia parcial (88 % de los ids existe)');
            $t->string('so_id_origen', 80)->nullable();
            $t->unsignedBigInteger('seguimiento_id')->nullable()->index('ix_08nkdbi');
            $t->dateTime('delivered_en', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('awb_numero', 100)->nullable();
            $t->integer('piezas')->nullable();
            $t->double('peso')->nullable();
            $t->string('escort_nombre', 20)->nullable()->comment('dato personal');
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->json('extra_stops')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_entrega_ordenes');
        ProteccionTransiciones::aplicar('bodega_entrega_ordenes', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('bodega_entrega_seguimiento', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1jx8848');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_03czz92');
            $t->string('so_numero', 24)->nullable();
            $t->string('deliver_hasta', 41)->nullable();
            $t->string('cliente_nombre', 31)->nullable()->comment('dato personal');
            $t->string('do_numero', 21)->nullable();
            $t->json('entrega_foto_urls')->nullable();
            $t->string('proveedor_nombre', 27)->nullable()->comment('dato personal');
            $t->integer('total_piezas')->nullable();
            $t->decimal('total_peso', 18, 4)->nullable();
            $t->integer('bup_cantidad')->nullable();
            $t->string('transport_tipo', 20)->nullable();
            $t->unsignedBigInteger('do_id')->nullable()->index('ix_1fneiyp')->comment('referencia parcial (0 % de los ids existe)');
            $t->string('do_id_origen', 80)->nullable();
            $t->string('chofer_patente', 190)->nullable();
            $t->string('receiver_id', 190)->nullable();
            $t->string('chofer_pin', 20)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('so_id')->nullable()->index('ix_1fcww46')->comment('referencia parcial (75 % de los ids existe)');
            $t->string('so_id_origen', 80)->nullable();
            $t->string('chofer_nombre', 29)->nullable()->comment('dato personal');
            $t->string('entrega_notas', 30)->nullable();
            $t->string('retiro_desde', 49)->nullable();
            $t->string('chofer_cola_id', 190)->nullable();
            $t->string('proveedor_id', 190)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('receiver_nombre', 33)->nullable()->comment('dato personal');
            $t->json('hitos_accepted_gps')->nullable();
            $t->dateTime('hitos_accepted_timestamp', 3)->nullable();
            $t->json('hitos_en_retiro_gps')->nullable();
            $t->dateTime('hitos_en_retiro_timestamp', 3)->nullable();
            $t->json('hitos_loaded_gps')->nullable();
            $t->dateTime('hitos_loaded_timestamp', 3)->nullable();
            $t->json('hitos_delivered_foto_urls')->nullable();
            $t->dateTime('hitos_delivered_timestamp', 3)->nullable();
            $t->json('hitos_delivered_gps')->nullable();
            $t->boolean('hitos_delivered_manual')->nullable();
            $t->string('estado', 21)->nullable();
            $t->json('extra_stops')->nullable();
            $t->json('uld_numbers')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_entrega_seguimiento');
        ProteccionTransiciones::aplicar('bodega_entrega_seguimiento', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('bodega_facturacion_cargos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1w8bpyx');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('so_id')->nullable()->index('ix_0hbj9p3')->comment('referencia parcial (98 % de los ids existe)');
            $t->string('so_id_origen', 80)->nullable();
            $t->string('so_numero', 24)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0vjfbpz');
            $t->string('cliente_nombre', 42)->nullable()->comment('dato personal');
            $t->string('servicio_tipo', 30)->nullable();
            $t->string('descripcion', 111)->nullable();
            $t->string('moneda', 20)->nullable();
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_0j6xbpe');
            $t->double('cantidad')->nullable();
            $t->decimal('tarifa_precio', 18, 4)->nullable();
            $t->string('tarifa_unidad', 24)->nullable();
            $t->string('detail', 50)->nullable();
            $t->unsignedBigInteger('wr_id')->nullable()->index('ix_0heqijy');
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 45)->nullable()->comment('dato personal');
            $t->decimal('monto', 18, 4)->nullable();
            $t->unsignedBigInteger('factura_id')->nullable()->index('ix_056hbml')->comment('referencia parcial (97 % de los ids existe)');
            $t->string('factura_id_origen', 80)->nullable();
            $t->string('factura_numero', 21)->nullable();
            $t->string('estado', 21)->nullable();
            $t->string('fuente', 24)->nullable();
            $t->text('awb_numero')->nullable();
            $t->string('po_numero', 20)->nullable();
            $t->integer('almacenaje_dias')->nullable();
            $t->dateTime('invalidated_en', 3)->nullable();
            $t->unsignedBigInteger('do_id')->nullable()->index('ix_0hq3934')->comment('referencia parcial (95 % de los ids existe)');
            $t->string('do_id_origen', 80)->nullable();
            $t->string('do_numero', 21)->nullable();
            $t->string('item_id', 32)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_facturacion_cargos');
        ProteccionTransiciones::aplicar('bodega_facturacion_cargos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('bodega_facturas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_01pq779');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('factura_numero', 21)->nullable();
            $t->unsignedBigInteger('so_id')->nullable()->index('ix_0n82w0r')->comment('referencia parcial (96 % de los ids existe)');
            $t->string('so_id_origen', 80)->nullable();
            $t->string('so_numero', 24)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0lng34r');
            $t->string('cliente_nombre', 57)->nullable()->comment('dato personal');
            $t->string('cliente_direccion', 57)->nullable()->comment('dato personal');
            $t->string('cliente_legal_nombre', 57)->nullable()->comment('dato personal');
            $t->text('awb_numero')->nullable();
            $t->string('wr_numero', 190)->nullable();
            $t->string('cargo_tipo', 20)->nullable();
            $t->string('cargo_modo', 20)->nullable();
            $t->string('reference', 105)->nullable();
            $t->dateTime('recibido_en', 3)->nullable();
            $t->dateTime('completado_en', 3)->nullable();
            $t->json('cargo_ids')->nullable();
            $t->decimal('subtotal', 18, 4)->nullable();
            $t->double('descuento')->nullable();
            $t->decimal('total', 18, 4)->nullable();
            $t->string('moneda', 20)->nullable();
            $t->string('pago_plazo', 24)->nullable();
            $t->integer('pago_plazo_dias')->nullable();
            $t->dateTime('vencimiento_fecha', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->dateTime('emitido_en', 3)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 44)->nullable()->comment('dato personal');
            $t->dateTime('enviado_en', 3)->nullable();
            $t->boolean('enviado_hasta_cliente')->nullable();
            $t->string('fuente', 20)->nullable();
            $t->string('po_numero', 20)->nullable();
            $t->date('factura_fecha')->nullable();
            $t->dateTime('ts_ts', 3)->nullable();
            $t->dateTime('pagado_en', 3)->nullable();
            $t->dateTime('anulado_en', 3)->nullable();
            $t->dateTime('unlocked_en', 3)->nullable();
            $t->string('anulado_motivo', 37)->nullable();
            $t->dateTime('resealed_en', 3)->nullable();
            $t->unsignedBigInteger('resealed_por_id')->nullable()->index('ix_19rhnvc');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_facturas');
        ProteccionTransiciones::aplicar('bodega_facturas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('bodega_facturas_cargos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_118ny5t');
            $t->unsignedBigInteger('id_id')->nullable()->index('ix_1fii5ni')->comment('referencia parcial (95 % de los ids existe)');
            $t->string('id_id_origen', 80)->nullable();
            $t->string('servicio_tipo', 30)->nullable();
            $t->string('descripcion', 111)->nullable();
            $t->decimal('monto', 18, 4)->nullable();
            $t->integer('almacenaje_dias')->nullable();
            $t->double('cantidad')->nullable();
            $t->string('unidad', 24)->nullable();
            $t->decimal('precio', 18, 4)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_facturas_cargos');

        Schema::create('bodega_facturas_change_bitacora', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_063y6le');
            $t->dateTime('en', 3)->nullable();
            $t->unsignedBigInteger('por_id')->nullable()->index('ix_0zcq2z1');
            $t->integer('total_antes')->nullable();
            $t->integer('total_despues')->nullable();
            $t->integer('lineas_antes')->nullable();
            $t->integer('lineas_despues')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('bodega_facturas_change_bitacora');
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['bodega_cliente_tarifa_excepciones', 'bodega_clientes', 'bodega_clientes_correo_recipients', 'bodega_entrega_ordenes', 'bodega_entrega_seguimiento', 'bodega_facturacion_cargos', 'bodega_facturas', 'bodega_facturas_cargos', 'bodega_facturas_change_bitacora']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
