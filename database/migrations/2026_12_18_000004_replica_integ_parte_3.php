<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Integraciones y automatizacion" (8 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('integ_iac_config', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0h67591');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->integer('embarcador_lineh')->nullable();
            $t->double('embarcador_x')->nullable();
            $t->double('embarcador_y')->nullable();
            $t->integer('embarcador_tamano')->nullable();
            $t->double('consignatario_y')->nullable();
            $t->integer('consignatario_x')->nullable();
            $t->integer('consignatario_lineh')->nullable();
            $t->integer('consignatario_tamano')->nullable();
            $t->double('agente_nombre_y')->nullable();
            $t->integer('agente_nombre_tamano')->nullable();
            $t->double('agente_nombre_x')->nullable();
            $t->integer('agente_addr_tamano')->nullable();
            $t->double('agente_addr_x')->nullable();
            $t->double('agente_addr_y')->nullable();
            $t->integer('agente_city_x')->nullable();
            $t->integer('agente_city_y')->nullable();
            $t->integer('agente_city_tamano')->nullable();
            $t->double('accounting_x')->nullable();
            $t->integer('accounting_tamano')->nullable();
            $t->double('accounting_y')->nullable();
            $t->double('iata_code_y')->nullable();
            $t->integer('iata_code_tamano')->nullable();
            $t->double('iata_code_x')->nullable();
            $t->integer('cuenta_no_tamano')->nullable();
            $t->double('cuenta_no_y')->nullable();
            $t->double('cuenta_no_x')->nullable();
            $t->integer('departure_x')->nullable();
            $t->double('departure_y')->nullable();
            $t->integer('departure_tamano')->nullable();
            $t->integer('reference_tamano')->nullable();
            $t->double('reference_y')->nullable();
            $t->integer('reference_x')->nullable();
            $t->double('hasta_iata_x')->nullable();
            $t->integer('hasta_iata_tamano')->nullable();
            $t->integer('hasta_iata_y')->nullable();
            $t->integer('por_primero_tamano')->nullable();
            $t->double('por_primero_x')->nullable();
            $t->double('por_primero_y')->nullable();
            $t->integer('chgs_code_tamano')->nullable();
            $t->double('chgs_code_x')->nullable();
            $t->integer('chgs_code_y')->nullable();
            $t->integer('ppd_x1_tamano')->nullable();
            $t->integer('ppd_x1_y')->nullable();
            $t->double('ppd_x1_x')->nullable();
            $t->integer('ppd_x2_y')->nullable();
            $t->integer('ppd_x2_tamano')->nullable();
            $t->double('ppd_x2_x')->nullable();
            $t->integer('coll_x1_tamano')->nullable();
            $t->double('coll_x1_y')->nullable();
            $t->double('coll_x1_x')->nullable();
            $t->integer('coll_x2_tamano')->nullable();
            $t->integer('coll_x2_x')->nullable();
            $t->integer('coll_x2_y')->nullable();
            $t->double('decl_customs_x')->nullable();
            $t->double('decl_customs_tamano')->nullable();
            $t->integer('decl_customs_y')->nullable();
            $t->double('dest_aeropuerto_x')->nullable();
            $t->double('dest_aeropuerto_y')->nullable();
            $t->integer('dest_aeropuerto_tamano')->nullable();
            $t->double('vuelo_fecha_y')->nullable();
            $t->integer('vuelo_fecha_x')->nullable();
            $t->double('vuelo_fecha_tamano')->nullable();
            $t->integer('insurance_x')->nullable();
            $t->double('insurance_tamano')->nullable();
            $t->double('insurance_y')->nullable();
            $t->integer('cargo_piezas_y')->nullable();
            $t->double('cargo_piezas_x')->nullable();
            $t->integer('cargo_piezas_tamano')->nullable();
            $t->integer('cargo_gw_tamano')->nullable();
            $t->double('cargo_gw_y')->nullable();
            $t->integer('cargo_gw_x')->nullable();
            $t->integer('cargo_rc_tamano')->nullable();
            $t->double('cargo_rc_x')->nullable();
            $t->double('cargo_rc_y')->nullable();
            $t->integer('cargo_chw_tamano')->nullable();
            $t->integer('cargo_chw_x')->nullable();
            $t->double('cargo_chw_y')->nullable();
            $t->integer('cargo_tarifa_tamano')->nullable();
            $t->double('cargo_tarifa_x')->nullable();
            $t->double('cargo_tarifa_y')->nullable();
            $t->double('cargo_total_y')->nullable();
            $t->integer('cargo_total_x')->nullable();
            $t->integer('cargo_total_tamano')->nullable();
            $t->integer('cargo_goods_tamano')->nullable();
            $t->double('cargo_goods_x')->nullable();
            $t->integer('cargo_goods_y')->nullable();
            $t->double('totals_piezas_y')->nullable();
            $t->double('totals_piezas_x')->nullable();
            $t->integer('totals_piezas_tamano')->nullable();
            $t->integer('totals_gw_tamano')->nullable();
            $t->integer('totals_gw_y')->nullable();
            $t->integer('totals_gw_x')->nullable();
            $t->integer('totals_total_tamano')->nullable();
            $t->double('totals_total_x')->nullable();
            $t->double('totals_total_y')->nullable();
            $t->double('prepaid_wt_y')->nullable();
            $t->double('prepaid_wt_x')->nullable();
            $t->integer('prepaid_wt_tamano')->nullable();
            $t->double('total_prepaid_x')->nullable();
            $t->integer('total_prepaid_tamano')->nullable();
            $t->double('total_prepaid_y')->nullable();
            $t->integer('embarcador_agente_tamano')->nullable();
            $t->integer('embarcador_agente_x')->nullable();
            $t->integer('embarcador_agente_y')->nullable();
            $t->double('representante_nombre_y')->nullable();
            $t->integer('representante_nombre_x')->nullable();
            $t->integer('representante_nombre_tamano')->nullable();
            $t->integer('carrier_agente_tamano')->nullable();
            $t->integer('carrier_agente_y')->nullable();
            $t->double('carrier_agente_x')->nullable();
            $t->json('datos_adicionales')->nullable()->comment('6 campos poco frecuentes');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_iac_config');
        ProteccionTransiciones::aplicar('integ_iac_config', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('integ_seguimiento_config', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0b4whlz');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->dateTime('ultimo_corrida', 3)->nullable();
            $t->integer('ultimo_corrida_stats_batched')->nullable();
            $t->integer('ultimo_corrida_stats_total')->nullable();
            $t->integer('ultimo_corrida_stats_errores')->nullable();
            $t->integer('ultimo_corrida_stats_success')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_seguimiento_config');
        ProteccionTransiciones::aplicar('integ_seguimiento_config', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('integ_seguimiento_config_ultimo_corrida_debug', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0jsegwv');
            $t->string('prefix', 20)->nullable();
            $t->string('awb', 22)->nullable();
            $t->string('modo', 20)->nullable();
            $t->string('resultstatus', 20)->nullable();
            $t->integer('resultlegs')->nullable();
            $t->string('resultflight', 20)->nullable();
            $t->string('url', 64)->nullable();
            $t->string('error', 51)->nullable();
            $t->text('snippet')->nullable();
            $t->integer('tables')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_seguimiento_config_ultimo_corrida_debug');

        Schema::create('integ_seguimiento_config_ultimo_corrida_errores', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1x2u5fk');
            $t->string('awb', 22)->nullable();
            $t->string('error', 51)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_seguimiento_config_ultimo_corrida_errores');

        Schema::create('integ_transport_hoja_alertas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0yxdf88');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('alerta_tipo', 33)->nullable();
            $t->string('estado', 20)->nullable();
            $t->text('mensaje')->nullable();
            $t->dateTime('creado_en_ts', 3)->nullable();
            $t->unsignedBigInteger('called_por_id')->nullable()->index('ix_035subf');
            $t->string('spreadsheet_id', 54)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_transport_hoja_alertas');
        ProteccionTransiciones::aplicar('integ_transport_hoja_alertas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('integ_transport_hoja_config', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_19npc3y');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('firm_code', 20)->nullable();
            $t->integer('window_dias_back')->nullable();
            $t->string('tab_nombre', 20)->nullable()->comment('dato personal');
            $t->string('spreadsheet_id', 54)->nullable();
            $t->boolean('habilitado')->nullable();
            $t->string('deliver_hasta_default', 20)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->integer('window_dias_fwd')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_transport_hoja_config');
        ProteccionTransiciones::aplicar('integ_transport_hoja_config', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('integ_transport_hoja_corridas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0d3rpdj');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->dateTime('corrida_en', 3)->nullable();
            $t->string('disparador', 21)->nullable();
            $t->string('triggered_por', 44)->nullable()->comment('dato personal');
            $t->string('estado', 20)->nullable();
            $t->boolean('prueba_corrida')->nullable();
            $t->integer('fuente_rows')->nullable();
            $t->integer('hoja_rows')->nullable();
            $t->json('appended')->nullable();
            $t->json('actualizado')->nullable();
            $t->integer('unchanged')->nullable();
            $t->integer('cells_written')->nullable();
            $t->integer('skipped_recibido')->nullable();
            $t->integer('skipped_no_awb')->nullable();
            $t->json('duplicates_found')->nullable();
            $t->json('columns_unmapped')->nullable();
            $t->json('colmap_detected')->nullable();
            $t->integer('bookings_leido')->nullable();
            $t->integer('vuelos_in_window')->nullable();
            $t->integer('transport_clientes')->nullable();
            $t->integer('duration_ms')->nullable();
            $t->string('spreadsheet_id', 54)->nullable();
            $t->string('tab_nombre', 20)->nullable()->comment('dato personal');
            $t->json('tabs_available')->nullable();
            $t->integer('header_row')->nullable();
            $t->integer('lfd_fuera_de_ventana')->nullable();
            $t->json('frozen_rows')->nullable();
            $t->json('sample_writes')->nullable();
            $t->integer('peso_filas_sin_dato')->nullable();
            $t->integer('peso_consultas')->nullable();
            $t->integer('peso_resueltos')->nullable();
            $t->json('peso_muestra')->nullable();
            $t->integer('tipo_filas_sin_dato')->nullable();
            $t->integer('tipo_consultas')->nullable();
            $t->integer('tipo_resueltos')->nullable();
            $t->json('tipo_muestra')->nullable();
            $t->integer('skipped_retiro_externo')->nullable();
            $t->string('peso_modo', 20)->nullable();
            $t->json('reasignadas')->nullable();
            $t->json('errores')->nullable();
            $t->integer('vuelos_pendiente')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_transport_hoja_corridas');
        ProteccionTransiciones::aplicar('integ_transport_hoja_corridas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('integ_transport_hoja_global', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_17beppr');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->integer('cb_max_rows')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->boolean('prueba_corrida')->nullable();
            $t->boolean('backfill_peso_habilitado')->nullable();
            $t->integer('backfill_peso_max')->nullable();
            $t->string('backfill_peso_modo', 20)->nullable();
            $t->string('backfill_tipo_modo', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_transport_hoja_global');
        ProteccionTransiciones::aplicar('integ_transport_hoja_global', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['integ_iac_config', 'integ_seguimiento_config', 'integ_seguimiento_config_ultimo_corrida_debug', 'integ_seguimiento_config_ultimo_corrida_errores', 'integ_transport_hoja_alertas', 'integ_transport_hoja_config', 'integ_transport_hoja_corridas', 'integ_transport_hoja_global']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
