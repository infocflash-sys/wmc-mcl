<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Aereo - nucleo operativo" (6 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('aereo_holds_firebase', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1qsx7k8');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('registro_principal_id')->nullable()->index('ix_0nwarzo')->comment('fila de aereo_holds que corresponde a este documento');
            $t->unsignedBigInteger('booking_id')->nullable()->index('ix_1aaxo37')->comment('referencia parcial (63 % de los ids existe)');
            $t->string('booking_id_origen', 80)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0mdjsin')->comment('referencia parcial (58 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->string('vuelo_numero', 30)->nullable();
            $t->string('vuelo_fecha', 190)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_110d412');
            $t->string('cliente_nombre', 22)->nullable()->comment('dato personal');
            $t->string('awb_numero', 25)->nullable();
            $t->string('bolsa', 29)->nullable();
            $t->string('box', 26)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->text('hold_foto_url')->nullable();
            $t->string('hold_foto_nombre_archivo', 46)->nullable()->comment('dato personal');
            $t->integer('hold_foto_version')->nullable();
            $t->dateTime('hold_foto_subido_en', 3)->nullable();
            $t->string('hold_foto_subido_por', 46)->nullable()->comment('dato personal');
            $t->boolean('hold_foto_modificado_seen')->nullable();
            $t->json('hold_foto_historial')->nullable();
            $t->string('estado', 29)->nullable();
            $t->string('cbp_notas', 20)->nullable();
            $t->string('cbp_released_por', 43)->nullable()->comment('dato personal');
            $t->dateTime('cbp_released_en', 3)->nullable();
            $t->string('cliente_documentos', 190)->nullable();
            $t->string('fly_vuelo_numero', 20)->nullable();
            $t->dateTime('instruction_en', 3)->nullable();
            $t->string('instruction', 20)->nullable();
            $t->unsignedBigInteger('instruction_por_id')->nullable()->index('ix_15mx3zk');
            $t->string('fly_vuelo_id', 190)->nullable();
            $t->string('fly_mawb', 20)->nullable();
            $t->string('fly_awb', 20)->nullable();
            $t->dateTime('fly_fecha_hora', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_holds_firebase');
        ProteccionTransiciones::aplicar('aereo_holds_firebase', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_inv_af_guias', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0z3vfix');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('modulo', 20)->nullable();
            $t->string('tipo', 20)->nullable();
            $t->string('estado', 20)->nullable();
            $t->boolean('en_bodega')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0uj5bzr');
            $t->string('cliente', 71)->nullable();
            $t->string('awb_1st', 29)->nullable();
            $t->string('awb_2nd', 23)->nullable();
            $t->string('mawb', 22)->nullable();
            $t->json('busqueda')->nullable();
            $t->string('booking_tipo', 20)->nullable();
            $t->text('docs_url')->nullable();
            $t->integer('pcs')->nullable();
            $t->double('gross')->nullable();
            $t->double('chw')->nullable();
            $t->boolean('mercancia_peligrosa')->nullable();
            $t->boolean('baterias_litio')->nullable();
            $t->string('scr_estado', 20)->nullable();
            $t->integer('scr_pcs')->nullable();
            $t->string('aerolinea', 27)->nullable();
            $t->string('aerolinea_detalle', 37)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_02xwv0u');
            $t->string('vuelo_numero', 27)->nullable();
            $t->dateTime('etd', 3)->nullable();
            $t->string('dest', 20)->nullable();
            $t->dateTime('recepcion_en', 3)->nullable();
            $t->string('recepcion_tipo', 20)->nullable();
            $t->string('recepcion_tipo_de', 20)->nullable();
            $t->dateTime('fechas_booking', 3)->nullable();
            $t->dateTime('fechas_documental', 3)->nullable();
            $t->dateTime('fechas_recibida', 3)->nullable();
            $t->dateTime('fechas_armado', 3)->nullable();
            $t->dateTime('fechas_despachada', 3)->nullable();
            $t->dateTime('fechas_entregada', 3)->nullable();
            $t->dateTime('fechas_parcial', 3)->nullable();
            $t->integer('ulds')->nullable();
            $t->integer('ulds_con_do')->nullable();
            $t->integer('ulds_entregados')->nullable();
            $t->string('do_numero', 20)->nullable();
            $t->string('manual_estado', 20)->nullable();
            $t->string('manual_por', 44)->nullable();
            $t->dateTime('manual_en', 3)->nullable();
            $t->string('manual_estado_automatico', 20)->nullable();
            $t->string('manual_origen', 42)->nullable();
            $t->unsignedBigInteger('booking_id')->nullable()->index('ix_0uwvlr6');
            $t->unsignedBigInteger('av_vuelo_id')->nullable()->index('ix_1q79vja');
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('af_rec_id')->nullable()->index('ix_1vrohtz')->comment('referencia parcial (100 % de los ids existe)');
            $t->string('af_rec_id_origen', 80)->nullable();
            $t->boolean('sin_do')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_inv_af_guias');
        ProteccionTransiciones::aplicar('aereo_inv_af_guias', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_inv_guias', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0nx4ta9');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('modulo', 20)->nullable();
            $t->string('fuente', 20)->nullable();
            $t->string('estado', 20)->nullable();
            $t->boolean('en_bodega')->nullable();
            $t->string('awb', 23)->nullable();
            $t->string('awb_1st', 29)->nullable();
            $t->json('busqueda')->nullable();
            $t->string('ingreso', 20)->nullable();
            $t->string('cliente', 71)->nullable();
            $t->string('iac', 71)->nullable();
            $t->integer('pcs')->nullable();
            $t->double('gross')->nullable();
            $t->double('chw')->nullable();
            $t->boolean('mercancia_peligrosa')->nullable();
            $t->boolean('baterias_litio')->nullable();
            $t->text('docs_url')->nullable();
            $t->string('scr_estado', 20)->nullable();
            $t->integer('scr_pcs')->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0pq1rti');
            $t->unsignedBigInteger('af_vuelo_id')->nullable()->index('ix_1nf5432');
            $t->string('vuelo_numero', 27)->nullable();
            $t->dateTime('etd', 3)->nullable();
            $t->string('dest', 20)->nullable();
            $t->dateTime('recepcion_en', 3)->nullable();
            $t->dateTime('fechas_booking', 3)->nullable();
            $t->dateTime('fechas_recibida', 3)->nullable();
            $t->dateTime('fechas_armado', 3)->nullable();
            $t->dateTime('fechas_parcial', 3)->nullable();
            $t->dateTime('fechas_despachada', 3)->nullable();
            $t->dateTime('fechas_documental', 3)->nullable();
            $t->integer('ulds')->nullable();
            $t->integer('ulds_con_do')->nullable();
            $t->boolean('sin_do')->nullable();
            $t->string('manual_estado_automatico', 20)->nullable();
            $t->string('manual_por', 44)->nullable();
            $t->dateTime('manual_en', 3)->nullable();
            $t->unsignedBigInteger('av_awb_id')->nullable()->index('ix_1hybc9b');
            $t->unsignedBigInteger('af_booking_id')->nullable()->index('ix_0n23xaa')->comment('referencia parcial (95 % de los ids existe)');
            $t->string('af_booking_id_origen', 80)->nullable();
            $t->unsignedBigInteger('af_rec_id')->nullable()->index('ix_106l74v')->comment('referencia parcial (100 % de los ids existe)');
            $t->string('af_rec_id_origen', 80)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_inv_guias');
        ProteccionTransiciones::aplicar('aereo_inv_guias', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_manifiestos_firebase', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1pqoh5a');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('registro_principal_id')->nullable()->index('ix_146o4s2')->comment('fila de aereo_manifiestos que corresponde a este documento');
            $t->string('awb_numero', 22)->nullable();
            $t->unsignedBigInteger('awb_normalized_id')->nullable()->index('ix_14ld7bq');
            $t->unsignedBigInteger('booking_id')->nullable()->index('ix_17acdf9')->comment('referencia parcial (88 % de los ids existe)');
            $t->string('booking_id_origen', 80)->nullable();
            $t->integer('awb_index')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_1f010ps');
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->text('fuente_archivo_url')->nullable();
            $t->string('fuente_archivo_nombre_archivo', 68)->nullable()->comment('dato personal');
            $t->string('subido_por', 43)->nullable()->comment('dato personal');
            $t->dateTime('subido_en', 3)->nullable();
            $t->string('parse_estado', 20)->nullable();
            $t->integer('total_bolsas')->nullable();
            $t->integer('total_packages')->nullable();
            $t->decimal('total_kg', 18, 4)->nullable();
            $t->integer('piezas_declared')->nullable();
            $t->boolean('piezas_match')->nullable();
            $t->integer('version')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_manifiestos_firebase');
        ProteccionTransiciones::aplicar('aereo_manifiestos_firebase', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_manifiestos_firebase_bolsas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1o8wflt');
            $t->string('bolsa_id', 26)->nullable();
            $t->integer('paquetes')->nullable();
            $t->double('kg')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_manifiestos_firebase_bolsas');

        Schema::create('aereo_planes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0xl2rdv');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->date('fecha')->nullable();
            $t->json('manual_vuelos')->nullable();
            $t->json('personnel')->nullable();
            $t->string('vuelo_planes_p39p3e5wjjnri8jrjct7_docs_ready', 20)->nullable();
            $t->string('vuelo_planes_p39p3e5wjjnri8jrjct7_cia_transporte', 20)->nullable();
            $t->string('vuelo_planes_p39p3e5wjjnri8jrjct7_horario_t_1h4kdk', 20)->nullable();
            $t->string('vuelo_planes_p39p3e5wjjnri8jrjct7_comentarios', 20)->nullable();
            $t->string('vuelo_planes_p39p3e5wjjnri8jrjct7_hora_prod_bodega', 23)->nullable();
            $t->string('vuelo_planes_p39p3e5wjjnri8jrjct7_k9', 20)->nullable();
            $t->string('vuelo_planes_a0nnyy1j6prd8jo9do5p_docs_ready', 20)->nullable();
            $t->string('vuelo_planes_a0nnyy1j6prd8jo9do5p_hora_prod_bodega', 21)->nullable();
            $t->string('vuelo_planes_a0nnyy1j6prd8jo9do5p_horario_t_avvfg0', 20)->nullable();
            $t->string('vuelo_planes_a0nnyy1j6prd8jo9do5p_comentarios', 20)->nullable();
            $t->string('vuelo_planes_a0nnyy1j6prd8jo9do5p_k9', 23)->nullable();
            $t->string('vuelo_planes_a0nnyy1j6prd8jo9do5p_cia_transporte', 20)->nullable();
            $t->string('vuelo_planes_we2xu8w2b6ocgich6nuo_docs_ready', 20)->nullable();
            $t->string('vuelo_planes_we2xu8w2b6ocgich6nuo_hora_prod_bodega', 21)->nullable();
            $t->string('vuelo_planes_we2xu8w2b6ocgich6nuo_horario_t_1yg5bp', 21)->nullable();
            $t->string('vuelo_planes_we2xu8w2b6ocgich6nuo_k9', 21)->nullable();
            $t->string('vuelo_planes_we2xu8w2b6ocgich6nuo_cia_transporte', 20)->nullable();
            $t->string('vuelo_planes_we2xu8w2b6ocgich6nuo_comentarios', 35)->nullable();
            $t->string('creado_por', 44)->nullable()->comment('dato personal');
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_planes');
        ProteccionTransiciones::aplicar('aereo_planes', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['aereo_holds_firebase', 'aereo_inv_af_guias', 'aereo_inv_guias', 'aereo_manifiestos_firebase', 'aereo_manifiestos_firebase_bolsas', 'aereo_planes']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
