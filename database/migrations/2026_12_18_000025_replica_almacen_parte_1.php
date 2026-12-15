<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Almacen y contenedores" (14 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('almacen_almacenaje_alerta_corridas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1u5zh54');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->boolean('prueba_corrida')->nullable();
            $t->dateTime('requested_en', 3)->nullable();
            $t->string('requested_por', 22)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('requested_por_correo_id')->nullable()->index('ix_1857x1d');
            $t->dateTime('finished_en', 3)->nullable();
            $t->text('error')->nullable();
            $t->string('estado', 20)->nullable();
            $t->json('resultado')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_almacenaje_alerta_corridas');
        ProteccionTransiciones::aplicar('almacen_almacenaje_alerta_corridas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_almacenaje_alertas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_199f8bb');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('country', 20)->nullable();
            $t->dateTime('ultimo_enviado_en', 3)->nullable();
            $t->string('po_numero', 22)->nullable();
            $t->string('wr_numero', 22)->nullable();
            $t->json('tiers_enviado')->nullable();
            $t->dateTime('primero_enviado_en', 3)->nullable();
            $t->integer('send_cantidad')->nullable();
            $t->json('ultimo_enviado_hasta')->nullable();
            $t->unsignedBigInteger('wr_id')->nullable()->index('ix_0z4con4');
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0g4f7g9');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_almacenaje_alertas');
        ProteccionTransiciones::aplicar('almacen_almacenaje_alertas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_cliente_facturacion_config', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_11gfla0');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('inout_logic', 20)->nullable();
            $t->integer('free_dias_loc')->nullable();
            $t->integer('free_dias_bond')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_cliente_facturacion_config');
        ProteccionTransiciones::aplicar('almacen_cliente_facturacion_config', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_cliente_facturacion_tarifas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0t6vxig');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0ddnwsm');
            $t->string('cliente_nombre', 31)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_0k4ogxf');
            $t->string('tarifa_nombre', 27)->nullable()->comment('dato personal');
            $t->string('facturacion_event', 20)->nullable();
            $t->string('unidad', 24)->nullable();
            $t->decimal('precio', 18, 4)->nullable();
            $t->boolean('activo')->nullable();
            $t->string('cargo_tipo', 20)->nullable();
            $t->string('remarks', 64)->nullable();
            $t->boolean('is_custom')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_cliente_facturacion_tarifas');
        ProteccionTransiciones::aplicar('almacen_cliente_facturacion_tarifas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_clientes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_13b87gc');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('nombre', 49)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->json('almacenaje_alerta_dias_bond')->nullable();
            $t->json('almacenaje_alerta_dias_loc')->nullable();
            $t->boolean('almacenaje_alerta_habilitado')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_clientes');
        ProteccionTransiciones::aplicar('almacen_clientes', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_clientes_consignatarios', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0zd4rxt');
            $t->string('notify_hasta', 36)->nullable();
            $t->string('nombre', 51)->nullable()->comment('dato personal');
            $t->string('full_direccion', 190)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_clientes_consignatarios');

        Schema::create('almacen_clientes_embarcadores', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_12kah8n');
            $t->string('nombre', 52)->nullable()->comment('dato personal');
            $t->string('city', 27)->nullable();
            $t->string('province', 27)->nullable();
            $t->string('zip', 20)->nullable();
            $t->string('country', 20)->nullable();
            $t->string('direccion', 85)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_clientes_embarcadores');

        Schema::create('almacen_clientes_correo_recipients', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1pxf9r6');
            $t->boolean('notify_wr')->nullable();
            $t->string('nombre', 37)->nullable()->comment('dato personal');
            $t->boolean('notify_docs')->nullable();
            $t->string('destino', 20)->nullable();
            $t->boolean('notify_gate_out')->nullable();
            $t->string('correo', 44)->nullable()->comment('dato personal');
            $t->boolean('notify_almacenaje')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_clientes_correo_recipients');

        Schema::create('almacen_consignatarios', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0t7uhpt');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('nombre', 51)->nullable()->comment('dato personal');
            $t->string('full_direccion', 51)->nullable()->comment('dato personal');
            $t->text('notify_hasta')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_consignatarios');
        ProteccionTransiciones::aplicar('almacen_consignatarios', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_despacho_loaded_piezas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_179wljb');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('codigo_barras_id')->nullable()->index('ix_09xt1w2');
            $t->unsignedBigInteger('despacho_id')->nullable()->index('ix_1gutb5e');
            $t->unsignedBigInteger('wr_id')->nullable()->index('ix_1xse9hs');
            $t->string('wr_numero', 22)->nullable();
            $t->unsignedBigInteger('wr_linea_id')->nullable()->index('ix_1s7rxc0');
            $t->integer('pieza_numero')->nullable();
            $t->string('po_numero', 26)->nullable();
            $t->dateTime('loaded_en', 3)->nullable();
            $t->string('loaded_por', 45)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_despacho_loaded_piezas');
        ProteccionTransiciones::aplicar('almacen_despacho_loaded_piezas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_despachos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1yuojmv');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('booking_numero', 28)->nullable();
            $t->string('contenedor_tamano', 20)->nullable();
            $t->string('naviera', 25)->nullable();
            $t->string('transport_empresa', 35)->nullable();
            $t->dateTime('scheduled_en', 3)->nullable();
            $t->json('consignatarios')->nullable();
            $t->json('destinos')->nullable();
            $t->json('cliente_names')->nullable();
            $t->json('cliente_ids')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 47)->nullable()->comment('dato personal');
            $t->string('loading_tipo', 20)->nullable();
            $t->boolean('drayage')->nullable();
            $t->boolean('hazmat')->nullable();
            $t->decimal('total_kg', 18, 4)->nullable();
            $t->string('booking_pedido_li', 29)->nullable();
            $t->json('po_numbers')->nullable();
            $t->string('contenedor_numero', 27)->nullable();
            $t->integer('total_cantidad')->nullable();
            $t->json('wr_ids')->nullable();
            $t->json('wr_numbers')->nullable();
            $t->decimal('total_cbm', 18, 4)->nullable();
            $t->string('seal_numero', 21)->nullable();
            $t->mediumText('gate_chofer_foto_url')->nullable()->comment('dato personal');
            $t->string('gate_chofer_license', 43)->nullable()->comment('dato personal');
            $t->mediumText('seal_foto_url')->nullable();
            $t->dateTime('gate_out_en', 3)->nullable();
            $t->string('gate_chofer_nombre', 43)->nullable()->comment('dato personal');
            $t->mediumText('contenedor_foto_url')->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('facturacion_estado', 20)->nullable();
            $t->unsignedBigInteger('factura_id')->nullable()->index('ix_0loi24j');
            $t->json('partial_wr_ids')->nullable();
            $t->string('naviera_other', 39)->nullable();
            $t->string('gate_out_informe_path', 82)->nullable();
            $t->string('gate_out_informe_por', 45)->nullable()->comment('dato personal');
            $t->dateTime('gate_out_informe_en', 3)->nullable();
            $t->text('gate_out_informe_url')->nullable();
            $t->json('partial_load')->nullable();
            $t->string('bol_numero', 28)->nullable();
            $t->string('camion_patente', 20)->nullable()->comment('dato personal');
            $t->json('cargo_foto_urls')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_despachos');
        ProteccionTransiciones::aplicar('almacen_despachos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('almacen_despachos_corrections', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0i4c8bx');
            $t->dateTime('corrected_en', 3)->nullable();
            $t->string('corrected_por', 47)->nullable()->comment('dato personal');
            $t->json('changes')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_despachos_corrections');

        Schema::create('almacen_despachos_linea_allocations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1paz9dn');
            $t->unsignedBigInteger('wr_id')->nullable()->index('ix_02av2cc');
            $t->unsignedBigInteger('wr_linea_id')->nullable()->index('ix_0t6l7kc')->comment('referencia parcial (96 % de los ids existe)');
            $t->string('wr_linea_id_origen', 80)->nullable();
            $t->integer('allocated_cantidad')->nullable();
            $t->integer('total_cantidad')->nullable();
            $t->double('cbm')->nullable();
            $t->integer('peso_kg')->nullable();
            $t->string('nota', 51)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_despachos_linea_allocations');

        Schema::create('almacen_despachos_return_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0drimn6');
            $t->dateTime('returned_en', 3)->nullable();
            $t->string('returned_por', 43)->nullable()->comment('dato personal');
            $t->string('motivo', 28)->nullable();
            $t->integer('port_hasta_almacen')->nullable();
            $t->integer('almacen_hasta_port')->nullable();
            $t->integer('waiting_hora')->nullable();
            $t->integer('weekend_tarifa')->nullable();
            $t->integer('total')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('almacen_despachos_return_events');
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['almacen_almacenaje_alerta_corridas', 'almacen_almacenaje_alertas', 'almacen_cliente_facturacion_config', 'almacen_cliente_facturacion_tarifas', 'almacen_clientes', 'almacen_clientes_consignatarios', 'almacen_clientes_embarcadores', 'almacen_clientes_correo_recipients', 'almacen_consignatarios', 'almacen_despacho_loaded_piezas', 'almacen_despachos', 'almacen_despachos_corrections', 'almacen_despachos_linea_allocations', 'almacen_despachos_return_events']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
