<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Screening y K9" (15 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('screening_dryrun', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0e4qpdc');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->dateTime('since', 3)->nullable();
            $t->dateTime('creado', 3)->nullable();
            $t->string('por', 20)->nullable();
            $t->string('resultado_estado', 20)->nullable();
            $t->integer('resultado_cantidad')->nullable();
            $t->integer('resultado_retriedunmatched')->nullable();
            $t->integer('escrituras_total')->nullable();
            $t->dateTime('terminado_en', 3)->nullable();
            $t->string('error', 190)->nullable();
            $t->string('estado', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_dryrun');
        ProteccionTransiciones::aplicar('screening_dryrun', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_dryrun_diag', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_13dijp0');
            $t->string('msgid', 26)->nullable();
            $t->string('outcome', 27)->nullable();
            $t->string('asunto', 62)->nullable();
            $t->integer('bodylen')->nullable();
            $t->string('topmime', 25)->nullable();
            $t->integer('pdfpartsfound')->nullable();
            $t->integer('parsedlines')->nullable();
            $t->integer('groups')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_dryrun_diag');

        Schema::create('screening_dryrun_escrituras', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0lxd034');
            $t->string('op', 22)->nullable();
            $t->string('path', 86)->nullable();
            $t->json('data')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_dryrun_escrituras');

        Schema::create('screening_events', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0dl3fxl');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('gmail_mensaje_id', 41)->nullable()->comment('dato personal');
            $t->text('gmail_asunto')->nullable()->comment('dato personal');
            $t->string('gmail_fecha', 190)->nullable();
            $t->text('pdf_url')->nullable();
            $t->string('pdf_almacenaje_path', 145)->nullable();
            $t->string('pdf_nombre_archivo', 89)->nullable()->comment('dato personal');
            $t->json('extracted')->nullable();
            $t->string('match_method', 27)->nullable();
            $t->string('matched_linea_awb', 22)->nullable();
            $t->string('match_estado', 20)->nullable();
            $t->string('error_motivo', 47)->nullable();
            $t->dateTime('processed_en', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->unsignedBigInteger('matched_booking_id')->nullable()->index('ix_17j0mqn')->comment('referencia parcial (98 % de los ids existe)');
            $t->string('matched_booking_id_origen', 80)->nullable();
            $t->string('matched_via', 44)->nullable();
            $t->unsignedBigInteger('matched_vuelo_id')->nullable()->index('ix_02v9soj')->comment('referencia parcial (98 % de los ids existe)');
            $t->string('matched_vuelo_id_origen', 80)->nullable();
            $t->string('near_match_suggestion', 188)->nullable();
            $t->dateTime('retried_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_events');
        ProteccionTransiciones::aplicar('screening_events', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_k9_config', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_07olivl');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->integer('tarifa_regular')->nullable();
            $t->integer('tarifa_adhoc')->nullable();
            $t->integer('minimo_primer_bloque_h')->nullable();
            $t->integer('tope_mcl_h')->nullable();
            $t->double('meta_kg')->nullable();
            $t->date('av_desde')->nullable();
            $t->date('av_hasta')->nullable();
            $t->json('alerta_para')->nullable();
            $t->json('phantom_para')->nullable();
            $t->json('cc_operaciones')->nullable();
            $t->json('accesos')->nullable();
            $t->date('control_desde')->nullable();
            $t->json('phantom_facturacion')->nullable();
            $t->unsignedBigInteger('origen_actualizado_por_id')->nullable()->index('ix_0fuk329');
            $t->string('alerta_hora', 20)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_config');
        ProteccionTransiciones::aplicar('screening_k9_config', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_k9_config_historial_tarifas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_034gft0');
            $t->dateTime('en', 3)->nullable();
            $t->string('por', 23)->nullable();
            $t->date('desde')->nullable();
            $t->integer('adhoc')->nullable();
            $t->integer('regular')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_config_historial_tarifas');

        Schema::create('screening_k9_config_preset', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0uordjv');
            $t->string('ini', 20)->nullable();
            $t->string('fin', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_config_preset');

        Schema::create('screening_k9_dias', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1a6qzfo');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->boolean('historico')->nullable();
            $t->string('fuente', 58)->nullable();
            $t->text('nota')->nullable();
            $t->string('actualizado_por', 44)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('envio_por', 44)->nullable();
            $t->dateTime('envio_en', 3)->nullable();
            $t->boolean('envio_historico')->nullable();
            $t->boolean('envio_tarde')->nullable();
            $t->boolean('envio_aproximado')->nullable();
            $t->unsignedBigInteger('envio_envio_id')->nullable()->index('ix_0drrj9l');
            $t->string('envio_gmail_id', 26)->nullable()->comment('dato personal');
            $t->json('alerta_21')->nullable();
            $t->boolean('sin_plan_dia_anterior')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_dias');
        ProteccionTransiciones::aplicar('screening_k9_dias', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_k9_dias_bloques', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1qw9ul4');
            $t->string('origen_id', 20)->nullable();
            $t->string('ini', 20)->nullable();
            $t->string('fin', 20)->nullable();
            $t->string('tarifa', 20)->nullable();
            $t->string('autoriza', 23)->nullable();
            $t->text('motivo')->nullable();
            $t->string('paga', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_dias_bloques');

        Schema::create('screening_k9_dias_plan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1ec3vqw');
            $t->string('ini', 20)->nullable();
            $t->string('fin', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_dias_plan');

        Schema::create('screening_k9_dias_ultimo_enviado', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1wx6j1o');
            $t->string('ini', 20)->nullable();
            $t->string('fin', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_dias_ultimo_enviado');

        Schema::create('screening_k9_dias_ultimo_enviado_bloques', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1gtl9sw');
            $t->string('origen_id', 20)->nullable();
            $t->string('ini', 20)->nullable();
            $t->string('fin', 20)->nullable();
            $t->string('tarifa', 20)->nullable();
            $t->string('autoriza', 23)->nullable();
            $t->text('motivo')->nullable();
            $t->string('paga', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_dias_ultimo_enviado_bloques');

        Schema::create('screening_k9_dias_cambios_enviados', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0ah7dmp');
            $t->string('por', 44)->nullable();
            $t->dateTime('en', 3)->nullable();
            $t->boolean('historico')->nullable();
            $t->json('bloques')->nullable();
            $t->unsignedBigInteger('envio_id')->nullable()->index('ix_0vsb8hk');
            $t->string('gmail_id', 26)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_dias_cambios_enviados');

        Schema::create('screening_k9_dias_correcciones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1d37kqk');
            $t->string('por', 44)->nullable();
            $t->dateTime('en', 3)->nullable();
            $t->string('motivo', 94)->nullable();
            $t->string('antes', 47)->nullable();
            $t->string('ahora', 34)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_dias_correcciones');

        Schema::create('screening_k9_envios', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_08u1e1f');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->date('dia')->nullable();
            $t->string('por', 44)->nullable();
            $t->string('por_nombre', 23)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->json('cc')->nullable();
            $t->text('texto')->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('tipo', 20)->nullable();
            $t->json('para')->nullable();
            $t->string('asunto', 71)->nullable();
            $t->string('gmail_id', 26)->nullable()->comment('dato personal');
            $t->dateTime('atendido_en', 3)->nullable();
            $t->dateTime('enviado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_envios');
        ProteccionTransiciones::aplicar('screening_k9_envios', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['screening_dryrun', 'screening_dryrun_diag', 'screening_dryrun_escrituras', 'screening_events', 'screening_k9_config', 'screening_k9_config_historial_tarifas', 'screening_k9_config_preset', 'screening_k9_dias', 'screening_k9_dias_bloques', 'screening_k9_dias_plan', 'screening_k9_dias_ultimo_enviado', 'screening_k9_dias_ultimo_enviado_bloques', 'screening_k9_dias_cambios_enviados', 'screening_k9_dias_correcciones', 'screening_k9_envios']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
