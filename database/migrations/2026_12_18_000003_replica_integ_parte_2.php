<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Integraciones y automatizacion" (12 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('integ_hoja_sincronizacion_corridas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0z5wk2x');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_17quu87');
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->string('reader', 20)->nullable();
            $t->string('reglas', 20)->nullable();
            $t->dateTime('corrida_en', 3)->nullable();
            $t->string('runtime_cuenta', 60)->nullable();
            $t->string('tab_nombre', 39)->nullable()->comment('dato personal');
            $t->integer('header_row')->nullable();
            $t->integer('columns_found')->nullable();
            $t->integer('rows_parsed')->nullable();
            $t->integer('bookings')->nullable();
            $t->integer('issues')->nullable();
            $t->integer('issues_por_estado_incompleta')->nullable();
            $t->integer('issues_por_estado_descartada')->nullable();
            $t->integer('avisos_al_cliente')->nullable();
            $t->boolean('prueba_corrida')->nullable();
            $t->string('estado', 20)->nullable();
            $t->integer('duration_ms')->nullable();
            $t->integer('comentarios_escritos')->nullable();
            $t->integer('comentarios_salteados')->nullable();
            $t->integer('rows_checked')->nullable();
            $t->integer('changes_detected')->nullable();
            $t->integer('holds_sincronizado')->nullable();
            $t->integer('changes_applied')->nullable();
            $t->integer('alertas_generated')->nullable();
            $t->integer('cells_written_back')->nullable();
            $t->boolean('circuit_broken')->nullable();
            $t->integer('cb_vuelos_creado')->nullable();
            $t->integer('cb_awbs_moved')->nullable();
            $t->integer('cb_gate_blocks')->nullable();
            $t->integer('empty_vuelos_cleaned')->nullable();
            $t->json('resumen')->nullable();
            $t->integer('total_cambios')->nullable();
            $t->integer('total_alertas')->nullable();
            $t->integer('corregidas_por_mcl')->nullable();
            $t->json('huerfanos')->nullable();
            $t->json('errores')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_corridas');
        ProteccionTransiciones::aplicar('integ_hoja_sincronizacion_corridas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('integ_hoja_sincronizacion_corridas_escrituras', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_19umivd');
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0l9w6um')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->unsignedBigInteger('booking_id')->nullable()->index('ix_0nqz9j6')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('booking_id_origen', 80)->nullable();
            $t->string('accion', 32)->nullable();
            $t->integer('lineas')->nullable();
            $t->integer('cambios')->nullable();
            $t->integer('frenadas')->nullable();
            $t->string('error', 190)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_corridas_escrituras');

        Schema::create('integ_hoja_sincronizacion_corridas_tab_col_maps', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0i11b7i');
            $t->string('tab', 24)->nullable();
            $t->json('colmap')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_corridas_tab_col_maps');

        Schema::create('integ_hoja_sincronizacion_global', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_165qek1');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->integer('cb_max_gate_blocks')->nullable();
            $t->integer('cb_max_moves')->nullable();
            $t->integer('cb_max_vuelos')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('actualizado_por', 51)->nullable()->comment('dato personal');
            $t->boolean('prueba_corrida')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_global');
        ProteccionTransiciones::aplicar('integ_hoja_sincronizacion_global', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('integ_hoja_sincronizacion_instantaneas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0ua6ml5');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_1wqau7r');
            $t->string('tab_nombre', 31)->nullable()->comment('dato personal');
            $t->json('row_hashes')->nullable();
            $t->integer('row_cantidad')->nullable();
            $t->dateTime('ultimo_sincronizacion_en_ts', 3)->nullable();
            $t->dateTime('ultimo_changed_en_ts', 3)->nullable();
            $t->dateTime('ultimo_checked_en_ts', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_instantaneas');
        ProteccionTransiciones::aplicar('integ_hoja_sincronizacion_instantaneas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('integ_hoja_sincronizacion_pedidos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0u15cey');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('requested_por', 44)->nullable()->comment('dato personal');
            $t->dateTime('requested_en', 3)->nullable();
            $t->dateTime('started_en', 3)->nullable();
            $t->dateTime('finished_en', 3)->nullable();
            $t->integer('total_alertas')->nullable();
            $t->integer('total_changes')->nullable();
            $t->string('estado', 20)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_1gzanuc');
            $t->json('resumen')->nullable();
            $t->dateTime('creado_en_ts', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_pedidos');
        ProteccionTransiciones::aplicar('integ_hoja_sincronizacion_pedidos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('integ_hoja_sincronizacion_prueba_corridas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0izzuuf');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_190oiix');
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->dateTime('corrida_en', 3)->nullable();
            $t->integer('summary_would_create_vuelos')->nullable();
            $t->integer('summary_would_move_awbs')->nullable();
            $t->integer('summary_would_add_awbs')->nullable();
            $t->integer('summary_would_remove_awbs')->nullable();
            $t->integer('summary_would_delete_empty_vuelos')->nullable();
            $t->string('reader', 20)->nullable();
            $t->string('tab_nombre', 20)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_prueba_corridas');
        ProteccionTransiciones::aplicar('integ_hoja_sincronizacion_prueba_corridas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('integ_hoja_sincronizacion_prueba_corridas_k1l9s8', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0c9lo4s');
            $t->string('tipo', 36)->nullable();
            $t->string('vuelo_numero', 20)->nullable();
            $t->dateTime('etd', 3)->nullable();
            $t->string('awb', 22)->nullable();
            $t->string('desde', 20)->nullable();
            $t->string('hasta', 20)->nullable();
            $t->string('vuelo_action', 22)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_prueba_corridas_k1l9s8');

        Schema::create('integ_hoja_sincronizacion_prueba_corridas_16n8ce', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_16gjd6n');
            $t->string('vuelo_numero', 20)->nullable();
            $t->string('vuelo_numero_raw', 20)->nullable();
            $t->string('aerolinea', 20)->nullable();
            $t->string('etd', 190)->nullable();
            $t->string('cutoff', 190)->nullable();
            $t->string('destino_id', 20)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0p3mc81');
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->string('booking_tipo', 20)->nullable();
            $t->json('awb_lineas')->nullable();
            $t->json('trace')->nullable();
            $t->string('cliente_notas', 23)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_prueba_corridas_16n8ce');

        Schema::create('integ_hoja_sincronizacion_prueba_corridas_issues', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1rou2iq');
            $t->json('filas')->nullable();
            $t->string('motivo', 83)->nullable();
            $t->string('codigo', 24)->nullable();
            $t->string('datos_awb1', 22)->nullable();
            $t->string('sugerencia', 66)->nullable();
            $t->string('estado', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_prueba_corridas_issues');

        Schema::create('integ_hoja_sincronizacion_prueba_corridas_avisos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_07lkuzd');
            $t->string('tipo', 20)->nullable();
            $t->integer('fila')->nullable();
            $t->string('columna', 20)->nullable();
            $t->string('texto', 88)->nullable();
            $t->string('pintar', 190)->nullable();
            $t->string('estado', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_prueba_corridas_avisos');

        Schema::create('integ_hoja_sincronizacion_vuelo_auditoria', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0vbhqoo');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('tipo', 34)->nullable();
            $t->string('fn', 28)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0np1pzj')->comment('referencia parcial (51 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->string('vuelo_numero', 25)->nullable();
            $t->string('etd', 190)->nullable();
            $t->string('aerolinea', 95)->nullable();
            $t->dateTime('creado_en_ts', 3)->nullable();
            $t->json('dest')->nullable();
            $t->string('disparador_awb', 22)->nullable();
            $t->string('deliverto_raw', 20)->nullable();
            $t->string('step', 20)->nullable();
            $t->date('etd_anterior')->nullable();
            $t->integer('candidates_cantidad')->nullable();
            $t->string('motivo', 29)->nullable();
            $t->dateTime('requested_etd', 3)->nullable();
            $t->dateTime('current_etd', 3)->nullable();
            $t->dateTime('candidate_etd', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_vuelo_auditoria');
        ProteccionTransiciones::aplicar('integ_hoja_sincronizacion_vuelo_auditoria', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['integ_hoja_sincronizacion_corridas', 'integ_hoja_sincronizacion_corridas_escrituras', 'integ_hoja_sincronizacion_corridas_tab_col_maps', 'integ_hoja_sincronizacion_global', 'integ_hoja_sincronizacion_instantaneas', 'integ_hoja_sincronizacion_pedidos', 'integ_hoja_sincronizacion_prueba_corridas', 'integ_hoja_sincronizacion_prueba_corridas_k1l9s8', 'integ_hoja_sincronizacion_prueba_corridas_16n8ce', 'integ_hoja_sincronizacion_prueba_corridas_issues', 'integ_hoja_sincronizacion_prueba_corridas_avisos', 'integ_hoja_sincronizacion_vuelo_auditoria']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
