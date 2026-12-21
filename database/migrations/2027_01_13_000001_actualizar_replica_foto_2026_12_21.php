<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pone al dia las tablas de replica con la foto de produccion del 21/12/2026 (contraste de esa fecha): tablas nuevas, columnas nuevas
 * y columnas que quedaron cortas o de otro tipo. GENERADA a partir de la diferencia entre el esquema regenerado y la base real
 * (las migraciones ya aplicadas no se editan). Nada se borra: solo se agregan y ensanchan columnas.
 */
return new class extends Migration
{
    /** Aplica el esquema nuevo una sola vez (si la tabla nueva ya existe, esa parte ya se aplico) y luego pasa a texto las columnas mixtas. */
    public function up(): void
    {
        if (! Schema::hasTable('screening_reproceso')) {
            $this->ampliarEsquema();
        }
        $this->convertirATexto();
    }

    /** Crea las tablas nuevas, agrega las columnas que faltan y ensancha las que quedaron cortas. */
    private function ampliarEsquema(): void
    {
        Schema::create('integ_transport_hoja_corridas_reasignadas', function (Blueprint $t) {
            $t->id();
            if (! Schema::hasColumn($t->getTable(), 'padre_id')) { $t->unsignedBigInteger('padre_id')->index('ix_091l33e'); }
            $t->integer('fila')->nullable();
            $t->string('antes', 21)->nullable();
            $t->string('ahora', 21)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_transport_hoja_corridas_reasignadas');
        if (Schema::hasColumn('integ_transport_hoja_corridas_reasignadas', 'estado_id')) {
            Schema::table('integ_transport_hoja_corridas_reasignadas', fn (Blueprint $t) => $t->foreign('estado_id')->references('id')->on('estados'));
        }
        Schema::create('uld_return_documentos_historial', function (Blueprint $t) {
            $t->id();
            if (! Schema::hasColumn($t->getTable(), 'padre_id')) { $t->unsignedBigInteger('padre_id')->index('ix_0x9vbw1'); }
            $t->integer('version')->nullable();
            $t->json('uld_codes')->nullable();
            $t->integer('uld_cantidad')->nullable();
            $t->integer('printed_cantidad')->nullable();
            $t->text('pdf_url')->nullable();
            $t->string('pdf_nombre_archivo', 57)->nullable()->comment('dato personal');
            $t->string('almacenaje_path', 78)->nullable();
            $t->string('recibido_por', 27)->nullable()->comment('dato personal');
            $t->string('remarks', 190)->nullable();
            $t->string('aerolinea', 20)->nullable();
            $t->json('clientes')->nullable();
            $t->dateTime('fecha', 3)->nullable();
            $t->string('autor', 45)->nullable();
            $t->dateTime('reemplazada_en', 3)->nullable();
            $t->string('reemplazada_por', 45)->nullable();
            $t->string('motivo', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('uld_return_documentos_historial');
        if (Schema::hasColumn('uld_return_documentos_historial', 'estado_id')) {
            Schema::table('uld_return_documentos_historial', fn (Blueprint $t) => $t->foreign('estado_id')->references('id')->on('estados'));
        }
        Schema::create('screening_reproceso', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_02q6zzq');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->dateTime('pedido_en', 3)->nullable();
            $t->dateTime('since', 3)->nullable();
            $t->string('pedido_por', 52)->nullable();
            $t->boolean('reparse')->nullable();
            $t->dateTime('iniciado_en', 3)->nullable();
            $t->json('resultado')->nullable();
            $t->dateTime('terminado_en', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_reproceso');
        ProteccionTransiciones::aplicar('screening_reproceso', 'registro_replica');   // estado del registro: activo / inactivo / archivado
        if (Schema::hasColumn('screening_reproceso', 'estado_id')) {
            Schema::table('screening_reproceso', fn (Blueprint $t) => $t->foreign('estado_id')->references('id')->on('estados'));
        }
        Schema::create('fact_freight_tarifa_periods', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_14kkp86');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            if (! Schema::hasColumn($t->getTable(), 'tarifa_id')) { $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_1v36lkd'); }
            $t->date('desde')->nullable();
            $t->date('hasta')->nullable();
            $t->decimal('tarifa_per_kg', 18, 4)->nullable();
            $t->decimal('combustible_recargo_per_kg', 18, 4)->nullable();
            $t->double('all_in_per_kg')->nullable();
            $t->boolean('anulada')->nullable();
            $t->integer('ediciones')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            if (! Schema::hasColumn($t->getTable(), 'origen_creado_por_id')) { $t->unsignedBigInteger('origen_creado_por_id')->nullable()->index('ix_0lus2un'); }
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_freight_tarifa_periods');
        ProteccionTransiciones::aplicar('fact_freight_tarifa_periods', 'registro_replica');   // estado del registro: activo / inactivo / archivado
        if (Schema::hasColumn('fact_freight_tarifa_periods', 'estado_id')) {
            Schema::table('fact_freight_tarifa_periods', fn (Blueprint $t) => $t->foreign('estado_id')->references('id')->on('estados'));
        }
        Schema::table('integ_hoja_sincronizacion_alertas', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'reviewed_nota')) { $t->string('reviewed_nota', 67)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'ultimo_seen')) { $t->dateTime('ultimo_seen', 3)->nullable(); }
        });
        Schema::table('integ_hoja_sincronizacion_corridas', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'tipo')) { $t->string('tipo', 20)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'started_en')) { $t->dateTime('started_en', 3)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'awbs_hasta_move')) { $t->integer('awbs_hasta_move')->nullable(); }
        });
        Schema::table('integ_transport_hoja_corridas', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'reasignables_vivas')) { $t->json('reasignables_vivas')->nullable(); }
        });
        Schema::table('mant_deletion_bitacora', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'correo_anterior')) { $t->string('correo_anterior', 46)->nullable()->comment('dato personal'); }
            if (! Schema::hasColumn($t->getTable(), 'correo_nuevo')) { $t->string('correo_nuevo', 45)->nullable()->comment('dato personal'); }
            if (! Schema::hasColumn($t->getTable(), 'nombre_anterior')) { $t->string('nombre_anterior', 25)->nullable()->comment('dato personal'); }
            if (! Schema::hasColumn($t->getTable(), 'nombre_nuevo')) { $t->string('nombre_nuevo', 24)->nullable()->comment('dato personal'); }
            if (! Schema::hasColumn($t->getTable(), 'wr_numero')) { $t->string('wr_numero', 22)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'actualizado_en_antes')) { $t->dateTime('actualizado_en_antes', 3)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'actualizado_en_despues')) { $t->dateTime('actualizado_en_despues', 3)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'cambio')) { $t->string('cambio', 53)->nullable(); }
        });
        Schema::table('aereo_bookings_firebase', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'screening_over')) { $t->boolean('screening_over')->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'screening_recalc_en')) { $t->dateTime('screening_recalc_en', 3)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'screening_por_awb')) { $t->json('screening_por_awb')->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'baterias_litio_recepcion')) { $t->boolean('baterias_litio_recepcion')->nullable(); }
        });
        Schema::table('aereo_manifiestos_firebase', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'registro_principal_id')) { $t->unsignedBigInteger('registro_principal_id')->nullable()->index('ix_146o4s2')->comment('fila de aereo_manifiestos que corresponde a este documento'); }
        });
        Schema::table('aereo_split_escaneos_firebase', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'registro_principal_id')) { $t->unsignedBigInteger('registro_principal_id')->nullable()->index('ix_1tkycxy')->comment('fila de aereo_split_escaneos que corresponde a este documento'); }
        });
        Schema::table('aereo_splits_firebase', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'registro_principal_id')) { $t->unsignedBigInteger('registro_principal_id')->nullable()->index('ix_11pynex')->comment('fila de aereo_splits que corresponde a este documento'); }
        });
        Schema::table('uld_return_documentos', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'edited_por')) { $t->string('edited_por', 45)->nullable()->comment('dato personal'); }
            if (! Schema::hasColumn($t->getTable(), 'edited_en')) { $t->dateTime('edited_en', 3)->nullable(); }
        });
        Schema::table('screening_dryrun', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'resultado')) { $t->json('resultado')->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'pedido_por')) { $t->string('pedido_por', 20)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'reparse')) { $t->boolean('reparse')->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'pedido_en')) { $t->dateTime('pedido_en', 3)->nullable(); }
        });
        Schema::table('screening_dryrun_diag', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'parser')) { $t->string('parser', 20)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'reprocesado')) { $t->integer('reprocesado')->nullable(); }
        });
        Schema::table('screening_events', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'mismatch')) { $t->boolean('mismatch')->nullable(); }
        });
        Schema::table('av_vuelos', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'estado_manual_en')) { $t->dateTime('estado_manual_en', 3)->nullable(); }
        });
        Schema::table('transp_horarios', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'drivers_armando_in')) { $t->string('drivers_armando_in', 20)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'drivers_armando_out')) { $t->string('drivers_armando_out', 20)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'drivers_etien_in')) { $t->string('drivers_etien_in', 20)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'drivers_etien_out')) { $t->string('drivers_etien_out', 20)->nullable(); }
        });
        Schema::table('transp_kpi_dia', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'sin_asignar_avianca')) { $t->integer('sin_asignar_avianca')->nullable(); }
        });
        Schema::table('fact_freight_tarifa_excepciones', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'creado_en')) { $t->dateTime('creado_en', 3)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'origen_creado_por_id')) { $t->unsignedBigInteger('origen_creado_por_id')->nullable()->index('ix_0jwdqlr'); }
            if (! Schema::hasColumn($t->getTable(), 'origen_actualizado_por_id')) { $t->unsignedBigInteger('origen_actualizado_por_id')->nullable()->index('ix_09idvly'); }
        });
        Schema::table('fact_freight_tarifa_historial', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'por')) { $t->string('por', 43)->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'periodo_id')) { $t->unsignedBigInteger('periodo_id')->nullable()->index('ix_0jtxjtz'); }
        });
        Schema::table('fact_freight_tarifas', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'creado_por')) { $t->string('creado_por', 43)->nullable()->comment('dato personal'); }
        });
        Schema::table('fact_tarifa_tarifario', function (Blueprint $t) {
            if (! Schema::hasColumn($t->getTable(), 'cliente_excepciones_od9vuu8bja68mesbdfyt')) { $t->integer('cliente_excepciones_od9vuu8bja68mesbdfyt')->nullable(); }
            if (! Schema::hasColumn($t->getTable(), 'cliente_minimums_od9vuu8bja68mesbdfyt')) { $t->integer('cliente_minimums_od9vuu8bja68mesbdfyt')->nullable(); }
        });
        Schema::table('integ_hoja_sincronizacion_alertas', function (Blueprint $t) {
            $t->string('awb_2nd', 32)->nullable()->change();
        });
        Schema::table('integ_hoja_sincronizacion_corridas', function (Blueprint $t) {
            $t->string('estado', 24)->nullable()->change();
        });
        Schema::table('integ_hoja_sincronizacion_corridas_tab_col_maps', function (Blueprint $t) {
            $t->string('tab', 27)->nullable()->change();
        });
        Schema::table('aereo_bookings_firebase', function (Blueprint $t) {
            $t->string('cliente_nombre', 35)->nullable()->change();
            $t->string('screening_details_mcl_representante', 38)->nullable()->change();
        });
        Schema::table('clientes_firebase', function (Blueprint $t) {
            $t->string('nombre', 35)->nullable()->change();
        });
        Schema::table('screening_events', function (Blueprint $t) {
            $t->string('error_motivo', 80)->nullable()->change();
        });
        Schema::table('av_manifiesto_checks_flagged_keywords', function (Blueprint $t) {
            $t->string('term', 134)->nullable()->change();
        });
        Schema::table('av_tampa_cargo_facturas', function (Blueprint $t) {
            $t->string('reference', 37)->nullable()->change();
        });
        Schema::table('av_vuelo_awbs', function (Blueprint $t) {
            $t->string('embarcador_telefono', 40)->nullable()->change();
        });
        Schema::table('transp_ts_dias_llegadas', function (Blueprint $t) {
            $t->string('chofer', 33)->nullable()->change();
        });
        Schema::table('transp_ts_llegadas', function (Blueprint $t) {
            $t->string('chofer', 33)->nullable()->change();
        });
        Schema::table('fact_freight_tarifa_historial', function (Blueprint $t) {
            $t->string('tipo', 28)->nullable()->change();
            $t->string('cliente_nombre', 35)->nullable()->change();
            $t->string('ruta', 43)->nullable()->change();
        });
        Schema::table('almacen_despachos', function (Blueprint $t) {
            $t->string('gate_out_informe_path', 89)->nullable()->change();
        });
        Schema::table('almacen_facturas', function (Blueprint $t) {
            $t->string('booking_numero', 28)->nullable()->change();
        });
        Schema::table('almacen_inventory_doc_bitacoras', function (Blueprint $t) {
            $t->string('cliente_nombre', 49)->nullable()->change();
        });
        Schema::table('almacen_inventory_documentos', function (Blueprint $t) {
            $t->string('cliente_nombre', 49)->nullable()->change();
        });
        Schema::table('almacen_inventory_documentos_comentarios', function (Blueprint $t) {
            $t->string('borrado_por', 40)->nullable()->change();
        });
        Schema::table('almacen_recibos', function (Blueprint $t) {
            $t->string('cliente_nombre', 49)->nullable()->change();
            $t->string('consignatario_nombre', 49)->nullable()->change();
        });
        Schema::table('almacen_skid_entregas', function (Blueprint $t) {
            $t->string('cliente_nombre', 35)->nullable()->change();
            $t->string('nota', 26)->nullable()->change();
        });
        Schema::table('kpi_guias', function (Blueprint $t) {
            $t->string('cliente_nombre', 35)->nullable()->change();
        });
    }

    /** Columnas cuyo dato llega con tipos mezclados: se guardan como texto (solo si todavia no lo son). */
    private function convertirATexto(): void
    {
        foreach ([['integ_hoja_sincronizacion_alertas_diffs', 'old_value'], ['av_awb_bitacoras', 'timestamp'], ['fact_freight_tarifa_historial_cambios', 'antes'], ['fact_freight_tarifa_historial_cambios', 'despues']] as [$tabla, $col]) {
            if (Schema::getColumnType($tabla, $col) !== 'text') {
                Schema::table($tabla, fn (Blueprint $t) => $t->text($col)->nullable()->change());
            }
        }
    }

    /** Las columnas agregadas y ensanchadas no se quitan (nada se borra); solo se retiran las protecciones de las tablas nuevas. */
    public function down(): void
    {
        foreach (['integ_transport_hoja_corridas_reasignadas', 'uld_return_documentos_historial', 'screening_reproceso', 'fact_freight_tarifa_periods'] as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
