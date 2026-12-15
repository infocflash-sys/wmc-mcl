<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Transporte y DO" (8 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('transp_chofer_cola', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_00yjior');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('chofer_nombre', 32)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('proveedor_id')->nullable()->index('ix_1xi5nt7');
            $t->string('proveedor_nombre', 27)->nullable()->comment('dato personal');
            $t->string('patente', 20)->nullable()->comment('dato personal');
            $t->double('gps_latitud')->nullable();
            $t->double('gps_longitud')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->dateTime('vence_en', 3)->nullable();
            $t->unsignedBigInteger('vinculado_do_id')->nullable()->index('ix_1nicsvw')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('vinculado_do_id_origen', 80)->nullable();
            $t->string('estado', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_chofer_cola');
        ProteccionTransiciones::aplicar('transp_chofer_cola', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_config', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1ky7g3e');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->boolean('activo')->nullable();
            $t->date('inicio')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_config');
        ProteccionTransiciones::aplicar('transp_config', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_entrega_ordenes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1myhnqd');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('do_numero', 20)->nullable();
            $t->string('estado', 20)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->json('awb_claves')->nullable();
            $t->string('custody_method', 24)->nullable();
            $t->text('escort_nombre')->nullable()->comment('dato personal');
            $t->json('ulds_loaded')->nullable();
            $t->string('ccsf_screening_tipo', 20)->nullable();
            $t->string('accepted_for', 20)->nullable();
            $t->string('origen', 20)->nullable();
            $t->unsignedBigInteger('chofer_cola_id')->nullable()->index('ix_09axoik')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('chofer_cola_id_origen', 80)->nullable();
            $t->string('creado_por', 45)->nullable()->comment('dato personal');
            $t->string('seguimiento_id', 190)->nullable();
            $t->string('mcl_agente', 45)->nullable();
            $t->string('seal_numero', 21)->nullable();
            $t->string('chofer_nombre', 32)->nullable()->comment('dato personal');
            $t->string('trucking_empresa', 28)->nullable();
            $t->dateTime('fecha', 3)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('chofer_pin', 20)->nullable()->comment('dato personal');
            $t->string('fuente', 22)->nullable();
            $t->unsignedBigInteger('av_do_id')->nullable()->index('ix_1wtig8k')->comment('referencia parcial (100 % de los ids existe)');
            $t->string('av_do_id_origen', 80)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_entrega_ordenes');
        ProteccionTransiciones::aplicar('transp_entrega_ordenes', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_entrega_ordenes_awb_entries', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1fwucnn');
            $t->double('peso')->nullable();
            $t->unsignedBigInteger('booking_id')->nullable()->index('ix_1vhs9i0');
            $t->string('booking_tipo', 20)->nullable();
            $t->string('awb_numero', 22)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_05wwyt0')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->boolean('has_bateria')->nullable();
            $t->string('destino', 22)->nullable();
            $t->string('vuelo_numero', 25)->nullable();
            $t->string('awb_1st_leg', 24)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_1lndrwt');
            $t->integer('awb_index')->nullable();
            $t->string('aerolinea', 95)->nullable();
            $t->integer('piezas')->nullable();
            $t->string('frozen_pc', 20)->nullable();
            $t->string('deliver_hasta', 95)->nullable();
            $t->string('cliente_nombre', 32)->nullable()->comment('dato personal');
            $t->json('selected_hawb_indices')->nullable();
            $t->string('agente_nombre', 190)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_entrega_ordenes_awb_entries');

        Schema::create('transp_entrega_seguimiento', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0ysnltk');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('aerolinea', 95)->nullable();
            $t->unsignedBigInteger('proveedor_id')->nullable()->index('ix_0p01cbs');
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('do_id')->nullable()->index('ix_0j9it5t')->comment('referencia parcial (62 % de los ids existe)');
            $t->string('do_id_origen', 80)->nullable();
            $t->string('chofer_pin', 20)->nullable()->comment('dato personal');
            $t->string('chofer_nombre', 32)->nullable()->comment('dato personal');
            $t->string('do_numero', 20)->nullable();
            $t->string('chofer_patente', 190)->nullable();
            $t->string('proveedor_nombre', 27)->nullable()->comment('dato personal');
            $t->json('corrections')->nullable();
            $t->unsignedBigInteger('chofer_cola_id')->nullable()->index('ix_061fjb5')->comment('referencia parcial (96 % de los ids existe)');
            $t->string('chofer_cola_id_origen', 80)->nullable();
            $t->json('hitos_llegada_mcl_gps')->nullable();
            $t->dateTime('hitos_llegada_mcl_timestamp', 3)->nullable();
            $t->json('hitos_camion_loaded_gps')->nullable();
            $t->dateTime('hitos_camion_loaded_timestamp', 3)->nullable();
            $t->text('hitos_camion_loaded_seal_foto_url')->nullable();
            $t->dateTime('hitos_llegada_aerolinea_timestamp', 3)->nullable();
            $t->json('hitos_llegada_aerolinea_gps')->nullable();
            $t->dateTime('hitos_gate_assigned_timestamp', 3)->nullable();
            $t->json('hitos_gate_assigned_gps')->nullable();
            $t->dateTime('hitos_unload_inicio_timestamp', 3)->nullable();
            $t->json('hitos_unload_inicio_gps')->nullable();
            $t->dateTime('hitos_unload_fin_timestamp', 3)->nullable();
            $t->json('hitos_unload_fin_gps')->nullable();
            $t->string('estado', 21)->nullable();
            $t->string('fuente', 22)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_entrega_seguimiento');
        ProteccionTransiciones::aplicar('transp_entrega_seguimiento', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_facturas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1hlk5g5');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('archivo_path', 136)->nullable();
            $t->string('archivo_nombre', 102)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('subida_por_id')->nullable()->index('ix_0qwkrj1');
            $t->dateTime('subida_en', 3)->nullable();
            $t->dateTime('leyendo_desde', 3)->nullable();
            $t->integer('lineas_con_dudas')->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('numero', 20)->nullable();
            $t->unsignedBigInteger('duplicada_de_id')->nullable()->index('ix_1cqbxa2');
            $t->string('error', 190)->nullable();
            $t->integer('suma_cent')->nullable();
            $t->integer('total_cent')->nullable();
            $t->date('vence')->nullable();
            $t->date('fecha')->nullable();
            $t->dateTime('leida_en', 3)->nullable();
            $t->string('ia_modelo', 27)->nullable();
            $t->string('proveedor', 20)->nullable();
            $t->string('conciliar_pedido', 190)->nullable();
            $t->json('conciliacion')->nullable();
            $t->json('meses')->nullable();
            $t->json('reparto')->nullable();
            $t->string('tipo_doc', 22)->nullable();
            $t->json('reclamo')->nullable();
            $t->unsignedBigInteger('espera_correccion_por_id')->nullable()->index('ix_08t01dn');
            $t->dateTime('espera_correccion_en', 3)->nullable();
            $t->boolean('final')->nullable();
            $t->string('reclamo_antes', 190)->nullable();
            $t->unsignedBigInteger('revisada_por_id')->nullable()->index('ix_0wa73u2');
            $t->dateTime('revisada_en', 3)->nullable();
            $t->date('fecha_corregida_antes_fecha')->nullable();
            $t->date('fecha_corregida_antes_vence')->nullable();
            $t->unsignedBigInteger('fecha_corregida_por_id')->nullable()->index('ix_1w9grup');
            $t->string('fecha_corregida_motivo', 44)->nullable();
            $t->dateTime('fecha_corregida_en', 3)->nullable();
            $t->string('aplica_a', 20)->nullable();
            $t->unsignedBigInteger('aplica_a_id')->nullable()->index('ix_1qucxsf');
            $t->json('dudas')->nullable();
            $t->string('motivo_anulacion', 89)->nullable();
            $t->unsignedBigInteger('reemplaza_a_id')->nullable()->index('ix_0f2oecg');
            $t->integer('version')->nullable();
            $t->unsignedBigInteger('reemplazada_por_id')->nullable()->index('ix_0ht0f8p');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_facturas');
        ProteccionTransiciones::aplicar('transp_facturas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_facturas_lineas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1gg1qxy');
            $t->integer('n')->nullable();
            $t->string('tipo', 23)->nullable();
            $t->text('descripcion')->nullable();
            $t->double('cantidad')->nullable();
            $t->decimal('tarifa', 18, 4)->nullable();
            $t->integer('monto_cent')->nullable();
            $t->date('fecha')->nullable();
            $t->string('fecha_texto', 20)->nullable();
            $t->string('chofer', 34)->nullable()->comment('dato personal');
            $t->json('guias')->nullable();
            $t->integer('unidades')->nullable();
            $t->json('notas')->nullable();
            $t->json('dos')->nullable();
            $t->json('dudas')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_facturas_lineas');

        Schema::create('transp_hechos_entrega', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1m9ixqz');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('id_id')->nullable()->index('ix_1ekua2s');
            $t->unsignedBigInteger('do_numero_id')->nullable()->index('ix_0yn3e7n');
            $t->date('dia')->nullable();
            $t->string('hora', 20)->nullable();
            $t->string('proveedor', 21)->nullable();
            $t->string('proveedor_texto', 27)->nullable();
            $t->string('chofer', 29)->nullable()->comment('dato personal');
            $t->integer('ulds')->nullable();
            $t->integer('guias')->nullable();
            $t->double('kg')->nullable();
            $t->string('kg_fuente', 20)->nullable();
            $t->string('horas_creada', 20)->nullable();
            $t->string('horas_llegada_mcl', 20)->nullable();
            $t->string('horas_cargado', 20)->nullable();
            $t->string('horas_llegada_aerolinea', 20)->nullable();
            $t->string('horas_fin', 20)->nullable();
            $t->string('horas_registro', 20)->nullable();
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_1krousg');
            $t->integer('costo_est_cent')->nullable();
            $t->boolean('fuera_horario')->nullable();
            $t->string('inicio', 20)->nullable();
            $t->string('inicio_fuente', 21)->nullable();
            $t->string('chofer_horario', 20)->nullable()->comment('dato personal');
            $t->string('h', 21)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_hechos_entrega');
        ProteccionTransiciones::aplicar('transp_hechos_entrega', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['transp_chofer_cola', 'transp_config', 'transp_entrega_ordenes', 'transp_entrega_ordenes_awb_entries', 'transp_entrega_seguimiento', 'transp_facturas', 'transp_facturas_lineas', 'transp_hechos_entrega']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
