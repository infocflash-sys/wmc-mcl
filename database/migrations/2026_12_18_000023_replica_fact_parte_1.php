<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Facturacion aerea" (9 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('fact_cargos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0aesg3l');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('booking_id')->nullable()->index('ix_0kz0vne');
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_1wqstp2')->comment('referencia parcial (100 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->integer('awb_index')->nullable();
            $t->unsignedBigInteger('facturacion_unidad_id')->nullable()->index('ix_0k2rnvm')->comment('referencia parcial (95 % de los ids existe)');
            $t->string('facturacion_unidad_id_origen', 80)->nullable();
            $t->string('scope', 20)->nullable();
            $t->string('awb_1st_leg', 35)->nullable();
            $t->string('awb_2nd_leg', 82)->nullable();
            $t->string('mawb_numero', 22)->nullable();
            $t->string('booking_tipo', 20)->nullable();
            $t->string('cargo_tipo', 23)->nullable();
            $t->integer('piezas')->nullable();
            $t->double('peso')->nullable();
            $t->decimal('cobrable_peso', 18, 4)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0kvpuen');
            $t->string('cliente_nombre', 29)->nullable()->comment('dato personal');
            $t->string('aerolinea', 95)->nullable();
            $t->string('vuelo_numero', 37)->nullable();
            $t->string('fuente', 25)->nullable();
            $t->string('added_por', 45)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_0i2ivwa');
            $t->dateTime('despachado_en', 3)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 45)->nullable()->comment('dato personal');
            $t->string('moneda', 20)->nullable();
            $t->boolean('minimo_cargo_applied')->nullable();
            $t->string('cargo_nombre', 67)->nullable()->comment('dato personal');
            $t->string('descripcion', 134)->nullable();
            $t->string('unidad', 20)->nullable();
            $t->double('cantidad')->nullable();
            $t->decimal('tarifa', 18, 4)->nullable();
            $t->decimal('total', 18, 4)->nullable();
            $t->unsignedBigInteger('factura_id')->nullable()->index('ix_060rtph');
            $t->string('estado', 20)->nullable();
            $t->unsignedBigInteger('freight_tarifa_id')->nullable()->index('ix_1vyrvly');
            $t->unsignedBigInteger('freight_excepcion_id')->nullable()->index('ix_0edt0un');
            $t->string('flete_minimo', 190)->nullable();
            $t->string('flete_sin_tarifa', 190)->nullable();
            $t->json('flete_desglose')->nullable();
            $t->text('minimo_waived_motivo')->nullable();
            $t->integer('minimo_waived_minimo')->nullable();
            $t->unsignedBigInteger('minimo_waived_por_id')->nullable()->index('ix_0vnemdz');
            $t->dateTime('minimo_waived_cuando', 3)->nullable();
            $t->decimal('tarifa_ajustado_tarifa', 18, 4)->nullable();
            $t->decimal('tarifa_ajustado_tarifa_tarifa', 18, 4)->nullable();
            $t->unsignedBigInteger('tarifa_ajustado_por_id')->nullable()->index('ix_0roccck');
            $t->dateTime('tarifa_ajustado_cuando', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_cargos');
        ProteccionTransiciones::aplicar('fact_cargos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('fact_cliente_notices', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0m60l5s');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('nombre', 24)->nullable()->comment('dato personal');
            $t->boolean('activo')->nullable();
            $t->string('concepto_factura', 24)->nullable();
            $t->decimal('tarifa_kg', 18, 4)->nullable();
            $t->integer('porcentaje_costo')->nullable();
            $t->boolean('cargo_activo')->nullable();
            $t->string('cargo_nombre', 21)->nullable()->comment('dato personal');
            $t->integer('cargo_desde')->nullable();
            $t->integer('cargo_hasta')->nullable();
            $t->integer('cargo_combustible')->nullable();
            $t->date('vigente_desde')->nullable();
            $t->integer('revision_meses')->nullable();
            $t->string('firmante_nombre', 22)->nullable()->comment('dato personal');
            $t->string('firmante_cargo', 33)->nullable();
            $t->string('firmante_telefono', 22)->nullable()->comment('dato personal');
            $t->string('titulo_alza', 46)->nullable();
            $t->text('cuerpo_alza')->nullable();
            $t->string('titulo_baja', 56)->nullable();
            $t->text('cuerpo_baja')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('origen_actualizado_por_id')->nullable()->index('ix_0s9880g');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_cliente_notices');
        ProteccionTransiciones::aplicar('fact_cliente_notices', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('fact_credito_notas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_14ctey8');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('modulo', 20)->nullable();
            $t->string('factura_collection', 22)->nullable();
            $t->unsignedBigInteger('factura_id')->nullable()->index('ix_0eq3bro');
            $t->string('factura_numero', 21)->nullable();
            $t->string('cliente_nombre', 22)->nullable()->comment('dato personal');
            $t->string('nc_numero', 20)->nullable();
            $t->date('issue_fecha')->nullable();
            $t->decimal('monto', 18, 4)->nullable();
            $t->string('motivo', 101)->nullable();
            $t->string('tipo', 24)->nullable();
            $t->boolean('factura_ya_corregida')->nullable();
            $t->string('aplicada_a', 21)->nullable();
            $t->decimal('factura_total_en_issue', 18, 4)->nullable();
            $t->string('estado', 20)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 42)->nullable()->comment('dato personal');
            $t->string('anulado_en', 190)->nullable();
            $t->string('anulado_por', 190)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_credito_notas');
        ProteccionTransiciones::aplicar('fact_credito_notas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('fact_facturas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0l8kacv');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('factura_numero', 21)->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_0yuyedd');
            $t->string('cliente_nombre', 29)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0nccws8')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->string('vuelo_numero', 37)->nullable();
            $t->string('aerolinea', 95)->nullable();
            $t->string('facturar_hasta_nombre', 45)->nullable()->comment('dato personal');
            $t->string('facturar_hasta_direccion', 60)->nullable()->comment('dato personal');
            $t->string('cuenta_numero', 20)->nullable();
            $t->string('reference', 166)->nullable();
            $t->json('cargo_ids')->nullable();
            $t->integer('linea_cantidad')->nullable();
            $t->decimal('subtotal', 18, 4)->nullable();
            $t->integer('impuesto')->nullable();
            $t->string('ajuste_clase', 20)->nullable();
            $t->string('ajuste_calc', 20)->nullable();
            $t->integer('ajuste_value')->nullable();
            $t->decimal('ajuste_monto', 18, 4)->nullable();
            $t->string('ajuste_nota', 20)->nullable();
            $t->decimal('total', 18, 4)->nullable();
            $t->string('nota', 120)->nullable();
            $t->string('moneda', 20)->nullable();
            $t->date('fecha')->nullable();
            $t->date('vencimiento_fecha')->nullable();
            $t->string('pago_plazo_etiqueta', 20)->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('pdf_url', 190)->nullable();
            $t->dateTime('enviado_en', 3)->nullable();
            $t->string('pagado_en', 190)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('origen_creado_por_id')->nullable()->index('ix_1m4i1bq');
            $t->decimal('redondeo_flete_monto', 18, 4)->nullable();
            $t->decimal('subtotal_cargos', 18, 4)->nullable();
            $t->dateTime('facturacion_review_dismissed_en', 3)->nullable();
            $t->unsignedBigInteger('facturacion_review_dismissed_por_id')->nullable()->index('ix_057hdzn');
            $t->boolean('facturacion_review_needed')->nullable();
            $t->boolean('manual')->nullable();
            $t->dateTime('facturacion_review_automatico_cleared_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_facturas');
        ProteccionTransiciones::aplicar('fact_facturas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('fact_facturas_facturacion_review_details', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1d4bu1x');
            $t->string('tipo', 30)->nullable();
            $t->double('old_value')->nullable();
            $t->double('new_value')->nullable();
            $t->string('descripcion', 76)->nullable();
            $t->string('awb_numero', 30)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_facturas_facturacion_review_details');

        Schema::create('fact_facturas_redondeo_flete', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_05nmajh');
            $t->string('descripcion', 37)->nullable();
            $t->integer('guias')->nullable();
            $t->integer('cantidad')->nullable();
            $t->double('exacto')->nullable();
            $t->decimal('tarifa_promedio', 18, 4)->nullable();
            $t->decimal('tarifa', 18, 4)->nullable();
            $t->decimal('monto', 18, 4)->nullable();
            $t->double('diferencia')->nullable();
            $t->decimal('tarifa_calculado', 18, 4)->nullable();
            $t->unsignedBigInteger('tarifa_manual_por_id')->nullable()->index('ix_16d09s1');
            $t->dateTime('tarifa_manual_cuando', 3)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_facturas_redondeo_flete');

        Schema::create('fact_freight_tarifa_excepciones', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0wlvygm');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_1i0u6ul');
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_17eaa3c');
            $t->decimal('tarifa_per_kg', 18, 4)->nullable();
            $t->integer('combustible_recargo_per_kg')->nullable();
            $t->double('all_in_per_kg')->nullable();
            $t->integer('minimo_per_awb')->nullable();
            $t->boolean('activo')->nullable();
            $t->string('cliente_nombre', 29)->nullable()->comment('dato personal');
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->double('premium_per_kg')->nullable();
            $t->string('actualizado_por', 38)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_freight_tarifa_excepciones');
        ProteccionTransiciones::aplicar('fact_freight_tarifa_excepciones', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('fact_freight_tarifa_historial', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_01gv1rz');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('tipo', 26)->nullable();
            $t->string('accion', 20)->nullable();
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_0u1a0ck')->comment('referencia parcial (40 % de los ids existe)');
            $t->string('tarifa_id_origen', 80)->nullable();
            $t->unsignedBigInteger('excepcion_id')->nullable()->index('ix_1hpjkjx');
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_1jl47f5');
            $t->string('cliente_nombre', 29)->nullable()->comment('dato personal');
            $t->string('ruta', 37)->nullable();
            $t->json('antes')->nullable();
            $t->json('despues')->nullable();
            $t->string('motivo', 83)->nullable();
            $t->unsignedBigInteger('por_id')->nullable()->index('ix_1nvch9c');
            $t->unsignedBigInteger('por_uid_id')->nullable()->index('ix_1j81r1j');
            $t->dateTime('cuando', 3)->nullable();
            $t->dateTime('cuando_servidor_ts', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_freight_tarifa_historial');
        ProteccionTransiciones::aplicar('fact_freight_tarifa_historial', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('fact_freight_tarifa_historial_cambios', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0wsy2ko');
            $t->string('campo', 31)->nullable();
            $t->double('antes')->nullable();
            $t->double('despues')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_freight_tarifa_historial_cambios');
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['fact_cargos', 'fact_cliente_notices', 'fact_credito_notas', 'fact_facturas', 'fact_facturas_facturacion_review_details', 'fact_facturas_redondeo_flete', 'fact_freight_tarifa_excepciones', 'fact_freight_tarifa_historial', 'fact_freight_tarifa_historial_cambios']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
