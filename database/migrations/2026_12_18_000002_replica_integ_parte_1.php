<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Integraciones y automatizacion" (6 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('integ_airfreight_iac_config', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1s5sdw3');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->integer('awb_prefix_left_tamano')->nullable();
            $t->double('awb_prefix_left_x')->nullable();
            $t->double('awb_prefix_left_y')->nullable();
            $t->double('awb_origen_left_y')->nullable();
            $t->double('awb_origen_left_x')->nullable();
            $t->integer('awb_origen_left_tamano')->nullable();
            $t->double('awb_serial_left_y')->nullable();
            $t->integer('awb_serial_left_tamano')->nullable();
            $t->double('awb_serial_left_x')->nullable();
            $t->double('awb_numero_y')->nullable();
            $t->integer('awb_numero_tamano')->nullable();
            $t->double('awb_numero_x')->nullable();
            $t->double('aerolinea_info_x')->nullable();
            $t->integer('aerolinea_info_lineh')->nullable();
            $t->integer('aerolinea_info_y')->nullable();
            $t->integer('aerolinea_info_tamano')->nullable();
            $t->integer('embarcador_lineh')->nullable();
            $t->double('embarcador_x')->nullable();
            $t->integer('embarcador_tamano')->nullable();
            $t->double('embarcador_y')->nullable();
            $t->double('consignatario_y')->nullable();
            $t->integer('consignatario_tamano')->nullable();
            $t->integer('consignatario_x')->nullable();
            $t->integer('consignatario_lineh')->nullable();
            $t->integer('agente_nombre_tamano')->nullable();
            $t->integer('agente_nombre_x')->nullable();
            $t->double('agente_nombre_y')->nullable();
            $t->double('agente_addr_x')->nullable();
            $t->double('agente_addr_tamano')->nullable();
            $t->double('agente_addr_y')->nullable();
            $t->double('agente_city_x')->nullable();
            $t->double('agente_city_tamano')->nullable();
            $t->double('agente_city_y')->nullable();
            $t->integer('accounting_tamano')->nullable();
            $t->integer('accounting_y')->nullable();
            $t->double('accounting_x')->nullable();
            $t->json('iata_code')->nullable();
            $t->integer('cuenta_no_y')->nullable();
            $t->integer('cuenta_no_tamano')->nullable();
            $t->double('cuenta_no_x')->nullable();
            $t->double('departure_x')->nullable();
            $t->double('departure_y')->nullable();
            $t->integer('departure_tamano')->nullable();
            $t->integer('reference_x')->nullable();
            $t->integer('reference_tamano')->nullable();
            $t->double('reference_y')->nullable();
            $t->double('hasta_iata_tamano')->nullable();
            $t->integer('hasta_iata_y')->nullable();
            $t->double('hasta_iata_x')->nullable();
            $t->double('por_primero_x')->nullable();
            $t->integer('por_primero_y')->nullable();
            $t->double('por_primero_tamano')->nullable();
            $t->double('chgs_code_x')->nullable();
            $t->integer('chgs_code_tamano')->nullable();
            $t->double('chgs_code_y')->nullable();
            $t->double('ppd_x1_x')->nullable();
            $t->double('ppd_x1_y')->nullable();
            $t->integer('ppd_x1_tamano')->nullable();
            $t->integer('ppd_x2_x')->nullable();
            $t->integer('ppd_x2_tamano')->nullable();
            $t->double('ppd_x2_y')->nullable();
            $t->double('coll_x1_y')->nullable();
            $t->double('coll_x1_x')->nullable();
            $t->integer('coll_x1_tamano')->nullable();
            $t->integer('coll_x2_tamano')->nullable();
            $t->double('coll_x2_y')->nullable();
            $t->double('coll_x2_x')->nullable();
            $t->integer('decl_customs_x')->nullable();
            $t->double('decl_customs_tamano')->nullable();
            $t->integer('decl_customs_y')->nullable();
            $t->integer('dest_aeropuerto_tamano')->nullable();
            $t->integer('dest_aeropuerto_x')->nullable();
            $t->double('dest_aeropuerto_y')->nullable();
            $t->double('vuelo_fecha_x')->nullable();
            $t->double('vuelo_fecha_y')->nullable();
            $t->double('vuelo_fecha_tamano')->nullable();
            $t->double('insurance_y')->nullable();
            $t->integer('insurance_tamano')->nullable();
            $t->double('insurance_x')->nullable();
            $t->double('cargo_piezas_y')->nullable();
            $t->integer('cargo_piezas_tamano')->nullable();
            $t->double('cargo_piezas_x')->nullable();
            $t->integer('cargo_gw_y')->nullable();
            $t->double('cargo_gw_x')->nullable();
            $t->integer('cargo_gw_tamano')->nullable();
            $t->double('cargo_chw_y')->nullable();
            $t->double('cargo_chw_x')->nullable();
            $t->integer('cargo_chw_tamano')->nullable();
            $t->integer('cargo_tarifa_tamano')->nullable();
            $t->double('cargo_tarifa_x')->nullable();
            $t->integer('cargo_tarifa_y')->nullable();
            $t->integer('cargo_total_tamano')->nullable();
            $t->double('cargo_total_x')->nullable();
            $t->double('cargo_total_y')->nullable();
            $t->double('cargo_goods_y')->nullable();
            $t->integer('cargo_goods_tamano')->nullable();
            $t->double('cargo_goods_x')->nullable();
            $t->integer('totals_piezas_tamano')->nullable();
            $t->double('totals_piezas_x')->nullable();
            $t->double('totals_piezas_y')->nullable();
            $t->integer('totals_gw_tamano')->nullable();
            $t->double('totals_gw_y')->nullable();
            $t->double('totals_gw_x')->nullable();
            $t->integer('totals_total_y')->nullable();
            $t->integer('totals_total_tamano')->nullable();
            $t->integer('totals_total_x')->nullable();
            $t->double('prepaid_wt_x')->nullable();
            $t->double('prepaid_wt_y')->nullable();
            $t->integer('prepaid_wt_tamano')->nullable();
            $t->unsignedBigInteger('origen_actualizado_por_id')->nullable()->index('ix_06f30ar');
            $t->json('datos_adicionales')->nullable()->comment('50 campos poco frecuentes');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_airfreight_iac_config');
        ProteccionTransiciones::aplicar('integ_airfreight_iac_config', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('integ_airfreight_iac_config_aerolinea_accounts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_12w7tfr');
            $t->string('awb_range_inicio', 20)->nullable();
            $t->boolean('activo')->nullable();
            $t->string('proximo_awb', 20)->nullable();
            $t->string('aerolinea_direccion', 51)->nullable()->comment('dato personal');
            $t->string('awb_range_fin', 20)->nullable();
            $t->string('cuenta_numero', 22)->nullable();
            $t->string('aerolinea_nombre', 30)->nullable()->comment('dato personal');
            $t->string('prefix', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_airfreight_iac_config_aerolinea_accounts');

        Schema::create('integ_airfreight_iac_config_authorized_reps', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0apehgw');
            $t->text('firma_url')->nullable();
            $t->boolean('is_default')->nullable();
            $t->string('titulo', 25)->nullable();
            $t->string('nombre', 25)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_airfreight_iac_config_authorized_reps');

        Schema::create('integ_hoja_sincronizacion_alertas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1qzew7a');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_1dtpfvs');
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->string('awb_1st', 37)->nullable();
            $t->string('alerta_tipo', 38)->nullable();
            $t->text('mensaje')->nullable();
            $t->string('estado', 20)->nullable();
            $t->json('creado_en')->nullable();
            $t->string('awb_2nd', 22)->nullable();
            $t->string('vuelo_numero', 33)->nullable();
            $t->string('system_vuelo', 23)->nullable();
            $t->string('etd', 190)->nullable();
            $t->string('resolved_por', 25)->nullable()->comment('dato personal');
            $t->dateTime('resolved_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_alertas');
        ProteccionTransiciones::aplicar('integ_hoja_sincronizacion_alertas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('integ_hoja_sincronizacion_alertas_diffs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_07ey3vb');
            $t->string('field', 23)->nullable();
            $t->string('new_value', 190)->nullable();
            $t->string('old_value', 190)->nullable();
            $t->string('system', 190)->nullable();
            $t->string('hoja', 190)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_alertas_diffs');

        Schema::create('integ_hoja_sincronizacion_configs', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0vl1tnn');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('reader', 20)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('spreadsheet_id', 54)->nullable();
            $t->string('booking_tipo', 20)->nullable();
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_139upn1');
            $t->boolean('habilitado')->nullable();
            $t->boolean('prueba_corrida')->nullable();
            $t->string('barrido_huerfanos', 20)->nullable();
            $t->string('tab_nombre_pattern', 20)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_hoja_sincronizacion_configs');
        ProteccionTransiciones::aplicar('integ_hoja_sincronizacion_configs', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['integ_airfreight_iac_config', 'integ_airfreight_iac_config_aerolinea_accounts', 'integ_airfreight_iac_config_authorized_reps', 'integ_hoja_sincronizacion_alertas', 'integ_hoja_sincronizacion_alertas_diffs', 'integ_hoja_sincronizacion_configs']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
