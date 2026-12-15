<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Transporte y DO" (12 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('transp_tarifas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_18vby0a');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('proveedor', 20)->nullable();
            $t->date('vigente_desde')->nullable();
            $t->json('reglas')->nullable();
            $t->string('nota', 184)->nullable();
            $t->string('creado_por', 71)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->date('vigente_hasta')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_tarifas');
        ProteccionTransiciones::aplicar('transp_tarifas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_ts_config', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1a08ksi');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->json('accesos')->nullable();
            $t->json('alerta_para')->nullable();
            $t->string('alerta_hora', 20)->nullable();
            $t->integer('aviso_min')->nullable();
            $t->integer('tolerancia_min')->nullable();
            $t->integer('radio_m')->nullable();
            $t->integer('jornada_h')->nullable();
            $t->double('mcl_longitud')->nullable();
            $t->double('mcl_latitud')->nullable();
            $t->unsignedBigInteger('origen_actualizado_por_id')->nullable()->index('ix_1rskrua');
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->json('proveedores')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_ts_config');
        ProteccionTransiciones::aplicar('transp_ts_config', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_ts_dias', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1gt4xmf');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->json('envio')->nullable();
            $t->boolean('historico')->nullable();
            $t->string('fuente', 37)->nullable();
            $t->string('nota', 190)->nullable();
            $t->string('actualizado_por', 44)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->json('avisos_no_llegada')->nullable();
            $t->json('alerta_22')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_ts_dias');
        ProteccionTransiciones::aplicar('transp_ts_dias', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_ts_dias_camiones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_14d40mh');
            $t->string('origen_id', 20)->nullable();
            $t->string('hora', 20)->nullable();
            $t->string('equipo', 20)->nullable();
            $t->string('proveedor', 20)->nullable();
            $t->string('nota', 137)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_ts_dias_camiones');

        Schema::create('transp_ts_dias_plan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_179i1aj');
            $t->string('hora', 20)->nullable();
            $t->string('equipo', 20)->nullable();
            $t->string('proveedor', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_ts_dias_plan');

        Schema::create('transp_ts_dias_ultimo_enviado', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1pwq3tr');
            $t->string('hora', 20)->nullable();
            $t->string('equipo', 20)->nullable();
            $t->string('proveedor', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_ts_dias_ultimo_enviado');

        Schema::create('transp_ts_dias_llegadas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0ai36rx');
            $t->string('origen_id', 30)->nullable();
            $t->string('chofer', 29)->nullable()->comment('dato personal');
            $t->string('proveedor', 20)->nullable();
            $t->string('equipo', 20)->nullable();
            $t->string('hora', 20)->nullable();
            $t->dateTime('en', 3)->nullable();
            $t->string('origen', 20)->nullable();
            $t->string('camion_id', 20)->nullable();
            $t->integer('dist_m')->nullable();
            $t->boolean('sin_ubicacion')->nullable();
            $t->boolean('lejos')->nullable();
            $t->boolean('nuevo')->nullable();
            $t->unsignedBigInteger('por_id')->nullable()->index('ix_1796qua');
            $t->string('motivo', 44)->nullable();
            $t->boolean('anulada')->nullable();
            $t->unsignedBigInteger('anulada_por_id')->nullable()->index('ix_0oedqrz');
            $t->string('anulada_motivo', 32)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_ts_dias_llegadas');

        Schema::create('transp_ts_dias_cambios_enviados', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0t2vf76');
            $t->unsignedBigInteger('por_id')->nullable()->index('ix_1rvwy8t');
            $t->dateTime('en', 3)->nullable();
            $t->unsignedBigInteger('envio_id')->nullable()->index('ix_0fxbruz');
            $t->json('correos')->nullable();
            $t->boolean('whatsapp')->nullable();
            $t->json('camiones')->nullable();
            $t->string('motivo', 30)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_ts_dias_cambios_enviados');

        Schema::create('transp_ts_envios', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1dpwnnk');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->date('dia')->nullable();
            $t->string('por', 44)->nullable();
            $t->string('por_nombre', 23)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('motivo', 30)->nullable();
            $t->boolean('whatsapp')->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('tipo', 20)->nullable();
            $t->dateTime('atendido_en', 3)->nullable();
            $t->dateTime('enviado_en', 3)->nullable();
            $t->string('error', 37)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_ts_envios');
        ProteccionTransiciones::aplicar('transp_ts_envios', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_ts_envios_correos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_03wgc6y');
            $t->string('proveedor', 20)->nullable();
            $t->json('para')->nullable();
            $t->string('gmail_id', 26)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_ts_envios_correos');

        Schema::create('transp_ts_llegadas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_10zfp8d');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('origen', 20)->nullable();
            $t->string('chofer', 29)->nullable()->comment('dato personal');
            $t->string('proveedor', 20)->nullable();
            $t->string('equipo', 20)->nullable();
            $t->boolean('nuevo')->nullable();
            $t->double('latitud')->nullable();
            $t->double('longitud')->nullable();
            $t->integer('precision')->nullable();
            $t->dateTime('creado_en_ts', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->integer('dist_m')->nullable();
            $t->string('hora', 20)->nullable();
            $t->dateTime('atendido_en', 3)->nullable();
            $t->date('dia')->nullable();
            $t->string('camion_id', 20)->nullable();
            $t->string('motivo', 44)->nullable();
            $t->unsignedBigInteger('por_id')->nullable()->index('ix_1wpj1cy');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_ts_llegadas');
        ProteccionTransiciones::aplicar('transp_ts_llegadas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('transp_ts_publico', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1b04s86');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->json('proveedores')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('transp_ts_publico');
        ProteccionTransiciones::aplicar('transp_ts_publico', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['transp_tarifas', 'transp_ts_config', 'transp_ts_dias', 'transp_ts_dias_camiones', 'transp_ts_dias_plan', 'transp_ts_dias_ultimo_enviado', 'transp_ts_dias_llegadas', 'transp_ts_dias_cambios_enviados', 'transp_ts_envios', 'transp_ts_envios_correos', 'transp_ts_llegadas', 'transp_ts_publico']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
