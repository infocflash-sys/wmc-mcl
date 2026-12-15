<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Almacen y contenedores" (9 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('almacen_facturacion_cargos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1wgm116');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('facturacion_event', 20)->nullable();
            $t->string('cargo_nombre', 60)->nullable()->comment('dato personal');
            $t->string('unidad', 24)->nullable();
            $t->double('cantidad')->nullable();
            $t->decimal('unidad_precio', 18, 4)->nullable();
            $t->decimal('total', 18, 4)->nullable();
            $t->string('moneda', 20)->nullable();
            $t->unsignedBigInteger('wr_id')->nullable()->index('ix_0mma0r1')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('wr_id_origen', 80)->nullable();
            $t->string('wr_numero', 22)->nullable();
            $t->string('po_numero', 190)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0ld8cus');
            $t->string('cliente_nombre', 49)->nullable()->comment('dato personal');
            $t->string('cargo_tipo', 20)->nullable();
            $t->unsignedBigInteger('origen_estado_id')->nullable()->index('ix_0gsocfb')->comment('referencia parcial (100 % de los ids existe)');
            $t->string('estado_id_origen', 80)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('despacho_id')->nullable()->index('ix_1ac1anj')->comment('referencia parcial (95 % de los ids existe)');
            $t->string('despacho_id_origen', 80)->nullable();
            $t->string('creado_por', 45)->nullable()->comment('dato personal');
            $t->string('fuente', 24)->nullable();
            $t->unsignedBigInteger('factura_id')->nullable()->index('ix_0hzn5lq');
            $t->string('factura_numero', 21)->nullable();
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_07ac9pd');
            $t->string('cliente_tarifa_id', 190)->nullable();
            $t->string('descripcion', 20)->nullable();
            $t->dateTime('registered_en', 3)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->boolean('manual')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_facturacion_cargos');
        ProteccionTransiciones::aplicar('almacen_facturacion_cargos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_facturacion_profiles', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1wz6q15');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_1igvilj');
            $t->string('cliente_nombre', 49)->nullable()->comment('dato personal');
            $t->string('cliente_nombre_2', 49)->nullable()->comment('dato personal');
            $t->json('destinos')->nullable();
            $t->text('notify_hasta')->nullable();
            $t->integer('pago_plazo_dias')->nullable();
            $t->string('pago_plazo_desde', 20)->nullable();
            $t->string('pago_plazo_clase', 20)->nullable();
            $t->string('observaciones', 20)->nullable();
            $t->boolean('activo')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_facturacion_profiles');
        ProteccionTransiciones::aplicar('almacen_facturacion_profiles', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_facturacion_profiles_contactos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_176vl22');
            $t->string('nombre', 37)->nullable()->comment('dato personal');
            $t->string('rol', 50)->nullable();
            $t->string('telefono', 40)->nullable()->comment('dato personal');
            $t->string('correo', 48)->nullable()->comment('dato personal');
            $t->boolean('activo')->nullable();
            $t->boolean('notify_wr')->nullable();
            $t->boolean('notify_despacho')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_facturacion_profiles_contactos');

        Schema::create('almacen_facturas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1dvw59y');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('factura_numero', 21)->nullable();
            $t->unsignedBigInteger('despacho_id')->nullable()->index('ix_0nleeub');
            $t->string('booking_numero', 25)->nullable();
            $t->string('contenedor_numero', 27)->nullable();
            $t->string('cliente_nombre', 49)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('profile_id')->nullable()->index('ix_1vkfkgf');
            $t->string('plazo', 20)->nullable();
            $t->string('ajuste_clase', 20)->nullable();
            $t->string('ajuste_calc', 20)->nullable();
            $t->integer('ajuste_value')->nullable();
            $t->decimal('ajuste_monto', 18, 4)->nullable();
            $t->string('ajuste_nota', 51)->nullable();
            $t->integer('impuesto')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->dateTime('enviado_en', 3)->nullable();
            $t->dateTime('fecha', 3)->nullable();
            $t->decimal('total', 18, 4)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->decimal('subtotal', 18, 4)->nullable();
            $t->dateTime('vencimiento_fecha', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->dateTime('anulado_en', 3)->nullable();
            $t->string('fuente', 20)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_1p0q13s');
            $t->string('notify_hasta', 190)->nullable();
            $t->json('contactos_correos')->nullable();
            $t->string('reference', 48)->nullable();
            $t->json('cargo_ids')->nullable();
            $t->string('moneda', 20)->nullable();
            $t->string('pago_plazo_clase', 20)->nullable();
            $t->integer('pago_plazo_dias')->nullable();
            $t->unsignedBigInteger('origen_creado_por_id')->nullable()->index('ix_186t1tb');
            $t->json('change_bitacora')->nullable();
            $t->decimal('descuento_monto', 18, 4)->nullable();
            $t->string('descuento_nota', 44)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_facturas');
        ProteccionTransiciones::aplicar('almacen_facturas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_facturas_cargos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_039afde');
            $t->unsignedBigInteger('id_id')->nullable()->index('ix_0uj2in1');
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_1ia29kp');
            $t->string('cliente_tarifa_id', 190)->nullable();
            $t->string('cargo_nombre', 45)->nullable()->comment('dato personal');
            $t->string('descripcion', 20)->nullable();
            $t->string('unidad', 20)->nullable();
            $t->integer('cantidad')->nullable();
            $t->integer('unidad_precio')->nullable();
            $t->integer('list_precio')->nullable();
            $t->integer('total')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_facturas_cargos');

        Schema::create('almacen_inventory_doc_bitacoras', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_09rxdtv');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('usuario_correo', 47)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('wr_id')->nullable()->index('ix_14xskic')->comment('referencia parcial (97 % de los ids existe)');
            $t->string('wr_id_origen', 80)->nullable();
            $t->string('cliente_nombre', 31)->nullable()->comment('dato personal');
            $t->dateTime('timestamp', 3)->nullable();
            $t->string('po_numero', 44)->nullable();
            $t->string('wr_numero', 178)->nullable();
            $t->string('action', 34)->nullable();
            $t->json('details')->nullable();
            $t->unsignedBigInteger('usuario_id')->nullable()->index('ix_082ojw7')->comment('referencia parcial (98 % de los ids existe)');
            $t->string('usuario_id_origen', 80)->nullable();
            $t->unsignedBigInteger('doc_recepcion_id')->nullable()->index('ix_1iqazf0')->comment('referencia parcial (100 % de los ids existe)');
            $t->string('doc_recepcion_id_origen', 80)->nullable();
            $t->unsignedBigInteger('booking_id')->nullable()->index('ix_0lip7co')->comment('referencia parcial (95 % de los ids existe)');
            $t->string('booking_id_origen', 80)->nullable();
            $t->string('awb_numero', 22)->nullable();
            $t->unsignedBigInteger('av_vuelo_id')->nullable()->index('ix_1kkde7w')->comment('referencia parcial (82 % de los ids existe)');
            $t->string('av_vuelo_id_origen', 80)->nullable();
            $t->unsignedBigInteger('av_awb_id')->nullable()->index('ix_1bcpll9')->comment('referencia parcial (94 % de los ids existe)');
            $t->string('av_awb_id_origen', 80)->nullable();
            $t->boolean('av_vuelo_creado')->nullable();
            $t->string('detail', 44)->nullable();
            $t->string('usuario', 45)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('uld_id')->nullable()->index('ix_05lijcc')->comment('referencia parcial (98 % de los ids existe)');
            $t->string('uld_id_origen', 80)->nullable();
            $t->string('uld_numero', 20)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0ib4vf8');
            $t->string('vuelo_numero', 20)->nullable();
            $t->integer('before_gross_peso_manual')->nullable();
            $t->integer('after_gross_peso_manual')->nullable();
            $t->double('net_peso_piezas')->nullable();
            $t->integer('net_peso_final')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_inventory_doc_bitacoras');
        ProteccionTransiciones::aplicar('almacen_inventory_doc_bitacoras', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_inventory_documentos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1lc7i9h');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('check_inv', 20)->nullable();
            $t->string('cliente_nombre', 31)->nullable()->comment('dato personal');
            $t->json('ultimo_modificado_en')->nullable();
            $t->string('ultimo_modificado_por', 47)->nullable()->comment('dato personal');
            $t->string('origen_id', 30)->nullable();
            $t->string('tarifario', 33)->nullable();
            $t->unsignedBigInteger('wr_id')->nullable()->index('ix_08piin6');
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_12cqujf');
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('check_pl', 20)->nullable();
            $t->string('wr_numero', 22)->nullable();
            $t->string('po_numero', 36)->nullable();
            $t->string('check_7512', 20)->nullable();
            $t->string('check_co', 20)->nullable();
            $t->string('br', 30)->nullable();
            $t->decimal('total_kg', 18, 4)->nullable();
            $t->string('check_dreb', 20)->nullable();
            $t->boolean('br_locked')->nullable();
            $t->string('proveedor', 52)->nullable();
            $t->string('check_mc', 20)->nullable();
            $t->boolean('tarifario_locked')->nullable();
            $t->integer('total_piezas')->nullable();
            $t->string('check_sli', 20)->nullable();
            $t->decimal('total_cbm', 18, 4)->nullable();
            $t->string('country', 20)->nullable();
            $t->string('cargo_tipo', 20)->nullable();
            $t->string('lifecycle_estado', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_inventory_documentos');
        ProteccionTransiciones::aplicar('almacen_inventory_documentos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_inventory_documentos_archivos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1ey8nxd');
            $t->string('origen_id', 40)->nullable();
            $t->string('subido_en', 190)->nullable();
            $t->text('url')->nullable();
            $t->string('almacenaje_path', 165)->nullable();
            $t->string('nombre_archivo', 112)->nullable()->comment('dato personal');
            $t->string('subido_por', 47)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_inventory_documentos_archivos');

        Schema::create('almacen_inventory_documentos_comentarios', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_03oslnm');
            $t->string('origen_id', 34)->nullable();
            $t->text('texto')->nullable();
            $t->string('usuario_nombre', 47)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('usuario_id')->nullable()->index('ix_1mxdome')->comment('referencia parcial (94 % de los ids existe)');
            $t->string('usuario_id_origen', 80)->nullable();
            $t->json('creado_en')->nullable();
            $t->boolean('borrado')->nullable();
            $t->dateTime('borrado_en', 3)->nullable();
            $t->string('borrado_por', 39)->nullable()->comment('dato personal');
            $t->string('creado_por', 40)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_inventory_documentos_comentarios');
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['almacen_facturacion_cargos', 'almacen_facturacion_profiles', 'almacen_facturacion_profiles_contactos', 'almacen_facturas', 'almacen_facturas_cargos', 'almacen_inventory_doc_bitacoras', 'almacen_inventory_documentos', 'almacen_inventory_documentos_archivos', 'almacen_inventory_documentos_comentarios']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
