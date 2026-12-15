<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "KPI y costos" (10 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('kpi_costos_cargos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1a3lu23');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('tipo', 20)->nullable();
            $t->date('desde')->nullable();
            $t->string('hasta', 20)->nullable();
            $t->string('reparto', 20)->nullable();
            $t->string('nota', 21)->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('creado_por', 64)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('linea_id')->nullable()->index('ix_0qo4weu');
            $t->string('linea_nombre', 31)->nullable()->comment('dato personal');
            $t->string('proveedor', 28)->nullable();
            $t->integer('monto_centavos')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('kpi_costos_cargos');
        ProteccionTransiciones::aplicar('kpi_costos_cargos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('kpi_costos_dia', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1b514to');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->date('dia')->nullable();
            $t->double('kg_doc_af')->nullable();
            $t->double('kg_doc_av')->nullable();
            $t->double('kg_rec_af')->nullable();
            $t->double('kg_rec_av')->nullable();
            $t->double('kg_prod_af')->nullable();
            $t->double('kg_prod_av')->nullable();
            $t->integer('costo_documental')->nullable();
            $t->integer('costo_recepcion')->nullable();
            $t->integer('costo_produccion')->nullable();
            $t->integer('costo_screening')->nullable();
            $t->integer('costo_indirecto')->nullable();
            $t->integer('costo_otros')->nullable();
            $t->integer('detalle_documental_horas_cent')->nullable();
            $t->integer('detalle_documental_pallets_cent')->nullable();
            $t->integer('detalle_documental_fijo_cent')->nullable();
            $t->integer('detalle_documental_minutos')->nullable();
            $t->integer('detalle_documental_personas')->nullable();
            $t->integer('detalle_recepcion_horas_cent')->nullable();
            $t->integer('detalle_recepcion_pallets_cent')->nullable();
            $t->integer('detalle_recepcion_fijo_cent')->nullable();
            $t->integer('detalle_recepcion_minutos')->nullable();
            $t->integer('detalle_recepcion_personas')->nullable();
            $t->integer('detalle_produccion_horas_cent')->nullable();
            $t->integer('detalle_produccion_pallets_cent')->nullable();
            $t->integer('detalle_produccion_fijo_cent')->nullable();
            $t->integer('detalle_produccion_minutos')->nullable();
            $t->integer('detalle_produccion_personas')->nullable();
            $t->integer('detalle_screening_horas_cent')->nullable();
            $t->integer('detalle_screening_pallets_cent')->nullable();
            $t->integer('detalle_screening_fijo_cent')->nullable();
            $t->integer('detalle_screening_minutos')->nullable();
            $t->integer('detalle_screening_personas')->nullable();
            $t->integer('detalle_indirecto_horas_cent')->nullable();
            $t->integer('detalle_indirecto_pallets_cent')->nullable();
            $t->integer('detalle_indirecto_fijo_cent')->nullable();
            $t->integer('detalle_indirecto_minutos')->nullable();
            $t->integer('detalle_indirecto_personas')->nullable();
            $t->integer('screening_servicio')->nullable();
            $t->integer('kg_estimado_doc_af')->nullable();
            $t->integer('kg_estimado_rec_af')->nullable();
            $t->double('prod_excluido_af_importado_av')->nullable();
            $t->double('prod_excluido_af_guias_en_av')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('screening_fuente', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('kpi_costos_dia');
        ProteccionTransiciones::aplicar('kpi_costos_dia', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('kpi_costos_dia_manual', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1wjhtw9');
            $t->unsignedBigInteger('cargo_id')->nullable()->index('ix_0uejm77');
            $t->unsignedBigInteger('linea_id')->nullable()->index('ix_1mpf45w');
            $t->string('linea', 31)->nullable();
            $t->string('grupo', 20)->nullable();
            $t->integer('centavos')->nullable();
            $t->boolean('ajuste')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('kpi_costos_dia_manual');

        Schema::create('kpi_costos_lineas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1eh3ja4');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('nombre', 44)->nullable()->comment('dato personal');
            $t->string('grupo', 20)->nullable();
            $t->string('reparto', 23)->nullable();
            $t->boolean('activa')->nullable();
            $t->string('cuenta_contable', 44)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('tipo', 27)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('kpi_costos_lineas');
        ProteccionTransiciones::aplicar('kpi_costos_lineas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('kpi_costos_pedidos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1hv1x7k');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('por', 34)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->dateTime('resultado_actualizado_en', 3)->nullable();
            $t->date('resultado_desde')->nullable();
            $t->date('resultado_hasta')->nullable();
            $t->integer('resultado_dias')->nullable();
            $t->string('resultado_por', 34)->nullable();
            $t->integer('resultado_segundos')->nullable();
            $t->integer('resultado_hechos_reconstruidos')->nullable();
            $t->date('desde')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('kpi_costos_pedidos');
        ProteccionTransiciones::aplicar('kpi_costos_pedidos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('kpi_guias', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1s4fsch');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('fila_id')->nullable()->index('ix_0qyik9d');
            $t->unsignedBigInteger('booking_id')->nullable()->index('ix_08komwq');
            $t->string('booking_tipo', 20)->nullable();
            $t->string('awb_numero', 22)->nullable();
            $t->string('cliente_nombre', 32)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_16mvf8v');
            $t->string('aerolinea', 95)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_05otqmu');
            $t->string('vuelo_numero', 37)->nullable();
            $t->string('destino', 20)->nullable();
            $t->string('tipo_vuelo', 20)->nullable();
            $t->double('kilos')->nullable();
            $t->dateTime('ingreso_doc', 3)->nullable();
            $t->dateTime('ingreso_fisico', 3)->nullable();
            $t->dateTime('armado_up_inicio', 3)->nullable();
            $t->dateTime('salida_bodega', 3)->nullable();
            $t->dateTime('llegada_destino', 3)->nullable();
            $t->string('transport_empresa', 28)->nullable();
            $t->double('dwell_hrs')->nullable();
            $t->double('transport_hrs')->nullable();
            $t->string('franja', 20)->nullable();
            $t->string('h', 26)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('kpi_guias');
        ProteccionTransiciones::aplicar('kpi_guias', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('kpi_hechos_recepcion', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1tgq547');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->json('gross_por_dia')->nullable();
            $t->json('piezas_por_dia')->nullable();
            $t->integer('piezas_total')->nullable();
            $t->json('dias')->nullable();
            $t->dateTime('reconstruido_en', 3)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('kpi_hechos_recepcion');
        ProteccionTransiciones::aplicar('kpi_hechos_recepcion', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('kpi_meta', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0h089n9');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('por', 20)->nullable();
            $t->integer('borrados')->nullable();
            $t->integer('posiciones')->nullable();
            $t->integer('segundos')->nullable();
            $t->string('modo', 20)->nullable();
            $t->string('alcance', 45)->nullable();
            $t->integer('guias')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->integer('escritos')->nullable();
            $t->date('hasta')->nullable();
            $t->date('desde')->nullable();
            $t->integer('dias')->nullable();
            $t->string('hechos_reconstruidos', 190)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('kpi_meta');
        ProteccionTransiciones::aplicar('kpi_meta', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('kpi_metas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1rzsgee');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0tvhbu0');
            $t->string('cliente_nombre', 27)->nullable()->comment('dato personal');
            $t->string('aerolinea', 20)->nullable();
            $t->integer('metas_pag_md')->nullable();
            $t->integer('metas_pmc_ld')->nullable();
            $t->integer('metas_fqa_ld')->nullable();
            $t->integer('metas_pla_ld')->nullable();
            $t->integer('metas_dqf_ld')->nullable();
            $t->integer('metas_ake_ld')->nullable();
            $t->integer('metas_pag_ld')->nullable();
            $t->integer('metas_pmc_md')->nullable();
            $t->integer('metas_pqa_ld')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('kpi_metas');
        ProteccionTransiciones::aplicar('kpi_metas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('kpi_pedidos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_11xngvc');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->boolean('completo')->nullable();
            $t->string('por', 44)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->dateTime('resultado_actualizado_en', 3)->nullable();
            $t->string('resultado_modo', 20)->nullable();
            $t->string('resultado_alcance', 45)->nullable();
            $t->string('resultado_por', 44)->nullable();
            $t->integer('resultado_posiciones')->nullable();
            $t->integer('resultado_guias')->nullable();
            $t->integer('resultado_escritos')->nullable();
            $t->integer('resultado_borrados')->nullable();
            $t->integer('resultado_segundos')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('kpi_pedidos');
        ProteccionTransiciones::aplicar('kpi_pedidos', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['kpi_costos_cargos', 'kpi_costos_dia', 'kpi_costos_dia_manual', 'kpi_costos_lineas', 'kpi_costos_pedidos', 'kpi_guias', 'kpi_hechos_recepcion', 'kpi_meta', 'kpi_metas', 'kpi_pedidos']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
