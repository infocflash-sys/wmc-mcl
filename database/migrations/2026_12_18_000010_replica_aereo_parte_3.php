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
        Schema::create('aereo_recepciones_firebase', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1ieuzm0');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('registro_principal_id')->nullable()->index('ix_05q70tw')->comment('fila de aereo_recepciones que corresponde a este documento');
            $t->string('awb_numero', 22)->nullable();
            $t->string('mawb_numero', 22)->nullable();
            $t->string('awb_1st_leg', 139)->nullable();
            $t->string('awb_2nd_leg', 22)->nullable();
            $t->string('cliente_nombre', 32)->nullable()->comment('dato personal');
            $t->string('embarcador_nombre', 77)->nullable()->comment('dato personal');
            $t->string('consignatario_nombre', 63)->nullable()->comment('dato personal');
            $t->string('destino', 23)->nullable();
            $t->integer('piezas')->nullable();
            $t->double('peso')->nullable();
            $t->decimal('cobrable_peso', 18, 4)->nullable();
            $t->string('uld_numero', 62)->nullable();
            $t->string('cargo_tipo_etiqueta', 20)->nullable();
            $t->boolean('has_baterias_litio')->nullable();
            $t->boolean('has_mercancia_peligrosa')->nullable();
            $t->string('cargo_tipo', 20)->nullable();
            $t->string('bup_numero', 62)->nullable();
            $t->string('almacen_tipo', 20)->nullable();
            $t->string('vuelo_numero', 25)->nullable();
            $t->string('chofer_nombre', 40)->nullable()->comment('dato personal');
            $t->string('chofer_id_numero', 50)->nullable()->comment('dato personal');
            $t->string('chofer_patente', 20)->nullable()->comment('dato personal');
            $t->string('chofer_empresa', 50)->nullable()->comment('dato personal');
            $t->text('chofer_id_url')->nullable()->comment('dato personal');
            $t->text('awb_copy_url')->nullable();
            $t->string('observaciones', 65)->nullable();
            $t->unsignedBigInteger('booking_id')->nullable()->index('ix_0g9bnub')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('booking_id_origen', 80)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_1rh2cf3')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->integer('awb_index')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 47)->nullable()->comment('dato personal');
            $t->string('almacen_numero', 20)->nullable();
            $t->string('almacen_estado', 20)->nullable();
            $t->string('estado', 26)->nullable();
            $t->string('awb_normalized', 21)->nullable();
            $t->string('agente_nombre', 28)->nullable()->comment('dato personal');
            $t->string('uld_aerolinea', 32)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('av_sincronizacion_vuelo_id')->nullable()->index('ix_00v702d')->comment('referencia parcial (79 % de los ids existe)');
            $t->string('av_sincronizacion_vuelo_id_origen', 80)->nullable();
            $t->unsignedBigInteger('av_sincronizacion_awb_id')->nullable()->index('ix_15fulno')->comment('referencia parcial (94 % de los ids existe)');
            $t->string('av_sincronizacion_awb_id_origen', 80)->nullable();
            $t->text('av_sincronizacion_error')->nullable();
            $t->string('av_sincronizacion_estado', 24)->nullable();
            $t->dateTime('av_sincronizacion_en', 3)->nullable();
            $t->dateTime('reconciled_en', 3)->nullable();
            $t->string('reconciled_por', 27)->nullable()->comment('dato personal');
            $t->dateTime('force_cerrado_en', 3)->nullable();
            $t->string('force_cerrado_por', 45)->nullable()->comment('dato personal');
            $t->integer('force_cerrado_pendiente')->nullable();
            $t->boolean('force_cerrado')->nullable();
            $t->boolean('force_av_sincronizacion')->nullable();
            $t->dateTime('split_repartido_en', 3)->nullable();
            $t->unsignedBigInteger('creada_desde_split_de_id')->nullable()->index('ix_13ynar9');
            $t->dateTime('reparado_en', 3)->nullable();
            $t->string('reparado_motivo', 108)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_recepciones_firebase');
        ProteccionTransiciones::aplicar('aereo_recepciones_firebase', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_retiro_ordenes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_06nf0q2');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('pu_numero', 20)->nullable();
            $t->dateTime('fecha', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('creado_en', 190)->nullable();
            $t->string('creado_por', 45)->nullable()->comment('dato personal');
            $t->string('trucking_empresa', 28)->nullable();
            $t->string('chofer_nombre', 31)->nullable()->comment('dato personal');
            $t->string('mcl_agente', 28)->nullable();
            $t->string('notas', 142)->nullable();
            $t->string('retiro_location', 45)->nullable();
            $t->string('drop_off_location', 52)->nullable();
            $t->string('retiro_fecha_hora', 190)->nullable();
            $t->string('chofer_pin', 20)->nullable()->comment('dato personal');
            $t->string('chofer_cola_id', 190)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_retiro_ordenes');
        ProteccionTransiciones::aplicar('aereo_retiro_ordenes', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_retiro_ordenes_lineas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_14pwol5');
            $t->string('cliente', 27)->nullable();
            $t->string('cliente_documento', 20)->nullable()->comment('dato personal');
            $t->string('awb', 24)->nullable();
            $t->string('pmc', 20)->nullable();
            $t->integer('piezas')->nullable();
            $t->double('peso')->nullable();
            $t->string('aerolinea', 20)->nullable();
            $t->string('picked_up_por', 20)->nullable()->comment('dato personal');
            $t->string('delivered_por', 20)->nullable()->comment('dato personal');
            $t->string('work_orden', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_retiro_ordenes_lineas');

        Schema::create('aereo_retiro_vocab', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1kif3cn');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('texto', 49)->nullable();
            $t->unsignedBigInteger('normalizado_id')->nullable()->index('ix_0tqd5wv');
            $t->string('clase', 21)->nullable();
            $t->boolean('excluye_retiro')->nullable();
            $t->integer('veces')->nullable();
            $t->json('campos')->nullable();
            $t->json('guias')->nullable();
            $t->dateTime('primera_vez', 3)->nullable();
            $t->unsignedBigInteger('revisado_por_id')->nullable()->index('ix_0mlsxza');
            $t->boolean('revisado')->nullable();
            $t->dateTime('revisado_en', 3)->nullable();
            $t->dateTime('ultima_vez', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_retiro_vocab');
        ProteccionTransiciones::aplicar('aereo_retiro_vocab', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_split_escaneos_firebase', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1f5irui');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('registro_principal_id')->nullable()->index('ix_1tkycxy')->comment('fila de aereo_split_escaneos que corresponde a este documento');
            $t->unsignedBigInteger('split_id')->nullable()->index('ix_0frgj4q');
            $t->string('awb_numero', 22)->nullable();
            $t->string('agente_correo', 44)->nullable()->comment('dato personal');
            $t->string('bolsa_id', 26)->nullable();
            $t->string('raw', 26)->nullable();
            $t->dateTime('en', 3)->nullable();
            $t->string('resultado', 20)->nullable();
            $t->string('fuente', 20)->nullable();
            $t->boolean('con_split_cerrado')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_split_escaneos_firebase');
        ProteccionTransiciones::aplicar('aereo_split_escaneos_firebase', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('aereo_splits_firebase', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_145l1g5');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('registro_principal_id')->nullable()->index('ix_11pynex')->comment('fila de aereo_splits que corresponde a este documento');
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->integer('rejected')->nullable();
            $t->string('agente_correo', 44)->nullable()->comment('dato personal');
            $t->string('awb_numero', 22)->nullable();
            $t->integer('expected_bolsas')->nullable();
            $t->unsignedBigInteger('manifiesto_id')->nullable()->index('ix_11jt19q');
            $t->dateTime('started_en', 3)->nullable();
            $t->integer('duplicates')->nullable();
            $t->json('manual')->nullable();
            $t->dateTime('reopened_en', 3)->nullable();
            $t->dateTime('cerrado_en', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->json('scanned')->nullable();
            $t->string('limpieza_pruebas', 145)->nullable();
            $t->text('informe_url')->nullable();
            $t->integer('informe_scanned')->nullable();
            $t->integer('informe_expected')->nullable();
            $t->dateTime('informe_generated_en', 3)->nullable();
            $t->string('informe_generated_por', 44)->nullable()->comment('dato personal');
            $t->string('informe_nombre_archivo', 45)->nullable()->comment('dato personal');
            $t->string('informe_path', 75)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('aereo_splits_firebase');
        ProteccionTransiciones::aplicar('aereo_splits_firebase', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['aereo_recepciones_firebase', 'aereo_retiro_ordenes', 'aereo_retiro_ordenes_lineas', 'aereo_retiro_vocab', 'aereo_split_escaneos_firebase', 'aereo_splits_firebase']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
