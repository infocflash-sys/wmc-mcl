<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Avianca / Tampa (vista aerolinea)" (13 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('av_facturas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1nhy22w');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('pago_plazo_etiqueta', 20)->nullable();
            $t->text('reference')->nullable();
            $t->decimal('fija_tarifa', 18, 4)->nullable();
            $t->string('cuenta_numero', 20)->nullable();
            $t->decimal('total_kg', 18, 4)->nullable();
            $t->string('ajuste_nota', 190)->nullable();
            $t->decimal('subtotal', 18, 4)->nullable();
            $t->date('vencimiento_fecha')->nullable();
            $t->decimal('total', 18, 4)->nullable();
            $t->string('creado_por', 43)->nullable()->comment('dato personal');
            $t->dateTime('fecha', 3)->nullable();
            $t->string('ajuste', 190)->nullable();
            $t->string('modo', 20)->nullable();
            $t->string('facturar_hasta_direccion', 51)->nullable()->comment('dato personal');
            $t->string('facturar_hasta_nombre', 26)->nullable()->comment('dato personal');
            $t->json('bracket_desarmado')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('factura_numero', 22)->nullable();
            $t->string('estado', 20)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_00u9hnj');
            $t->string('vuelo_numero', 20)->nullable();
            $t->string('periodo', 20)->nullable();
            $t->date('periodo_inicio')->nullable();
            $t->date('periodo_fin')->nullable();
            $t->string('fuente', 20)->nullable();
            $t->string('fuente_nota', 184)->nullable();
            $t->dateTime('corrected_en', 3)->nullable();
            $t->json('previous_values')->nullable();
            $t->string('corrected_por', 42)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_facturas');
        ProteccionTransiciones::aplicar('av_facturas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_facturas_lineas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_04u5ndn');
            $t->double('gross_peso_kg')->nullable();
            $t->double('whr_peso_kg')->nullable();
            $t->decimal('tarifa', 18, 4)->nullable();
            $t->string('vuelo_numero', 20)->nullable();
            $t->string('awb_numero', 23)->nullable();
            $t->decimal('total', 18, 4)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_facturas_lineas');

        Schema::create('av_facturas_vuelos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0ehhvg1');
            $t->dateTime('fecha', 3)->nullable();
            $t->decimal('total_kg', 18, 4)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0j4ldau')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->string('vuelo_numero', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_facturas_vuelos');

        Schema::create('av_facturas_manual_cargos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1waylc9');
            $t->string('descripcion', 61)->nullable();
            $t->integer('cantidad')->nullable();
            $t->decimal('tarifa', 18, 4)->nullable();
            $t->decimal('total', 18, 4)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_facturas_manual_cargos');

        Schema::create('av_manifiesto_checks', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0m5f9ce');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0wdmzyx')->comment('referencia parcial (99 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->unsignedBigInteger('awb_id')->nullable()->index('ix_0xy0tyg')->comment('referencia parcial (97 % de los ids existe)');
            $t->string('awb_id_origen', 80)->nullable();
            $t->string('awb_numero', 23)->nullable();
            $t->text('doc_url')->nullable();
            $t->string('doc_nombre_archivo', 186)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 44)->nullable()->comment('dato personal');
            $t->text('ai_summary')->nullable();
            $t->string('ai_estado', 20)->nullable();
            $t->string('estado', 20)->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->string('resolved_por', 44)->nullable()->comment('dato personal');
            $t->dateTime('resolved_en', 3)->nullable();
            $t->text('resolved_nota')->nullable();
            $t->text('ai_error')->nullable();
            $t->dateTime('replaced_en', 3)->nullable();
            $t->json('vuelo_corregido')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_manifiesto_checks');
        ProteccionTransiciones::aplicar('av_manifiesto_checks', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_manifiesto_checks_flagged_keywords', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_053xvzy');
            $t->string('term', 70)->nullable();
            $t->string('category', 72)->nullable();
            $t->string('severity', 23)->nullable();
            $t->integer('page')->nullable();
            $t->string('reference', 113)->nullable();
            $t->text('context')->nullable();
            $t->integer('page_actual')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_manifiesto_checks_flagged_keywords');

        Schema::create('av_manual_cargos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_00bk7cz');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->decimal('tarifa', 18, 4)->nullable();
            $t->decimal('total', 18, 4)->nullable();
            $t->string('descripcion', 28)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0ypcxec');
            $t->integer('cantidad')->nullable();
            $t->unsignedBigInteger('origen_creado_por_id')->nullable()->index('ix_19grhp6');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_manual_cargos');
        ProteccionTransiciones::aplicar('av_manual_cargos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_mercancia_peligrosa_dictionary', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1fki5ao');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_mercancia_peligrosa_dictionary');
        ProteccionTransiciones::aplicar('av_mercancia_peligrosa_dictionary', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_mercancia_peligrosa_dictionary_keywords', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1u3k4wl');
            $t->string('category', 20)->nullable();
            $t->boolean('activo')->nullable();
            $t->string('severity', 20)->nullable();
            $t->string('term', 29)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_mercancia_peligrosa_dictionary_keywords');

        Schema::create('av_pallet_tags', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1ydtqab');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_065h0qs');
            $t->string('destino', 20)->nullable();
            $t->text('doc_url')->nullable();
            $t->string('doc_nombre_archivo', 189)->nullable()->comment('dato personal');
            $t->string('fuente_nombre_archivo', 186)->nullable()->comment('dato personal');
            $t->integer('fuente_page')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('subido_por', 45)->nullable()->comment('dato personal');
            $t->date('fecha')->nullable();
            $t->string('prepared_por', 24)->nullable()->comment('dato personal');
            $t->decimal('total_peso_kg', 18, 4)->nullable();
            $t->string('pallet_numero', 21)->nullable();
            $t->integer('total_piezas')->nullable();
            $t->dateTime('ai_processed_en', 3)->nullable();
            $t->json('unmatched_lineas')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('duplicate_of_id')->nullable()->index('ix_1tj6w00');
            $t->string('ai_estado', 20)->nullable();
            $t->boolean('screeneadas')->nullable();
            $t->json('notas')->nullable();
            $t->integer('total_peso_lbs')->nullable();
            $t->string('fuente', 22)->nullable();
            $t->string('duplicado_nota', 93)->nullable();
            $t->integer('tare_kg')->nullable();
            $t->integer('gross_peso_kg')->nullable();
            $t->string('screening_certificado_id', 190)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_pallet_tags');
        ProteccionTransiciones::aplicar('av_pallet_tags', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_pallet_tags_lineas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0l2a4dc');
            $t->string('awb_numero', 23)->nullable();
            $t->integer('piezas')->nullable();
            $t->double('peso_kg')->nullable();
            $t->string('remark', 30)->nullable();
            $t->string('corregido', 80)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_pallet_tags_lineas');

        Schema::create('av_physical_piezas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_12v9ljn');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0dt2uis')->comment('referencia parcial (93 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->unsignedBigInteger('awb_id')->nullable()->index('ix_1tj0ws5')->comment('referencia parcial (93 % de los ids existe)');
            $t->string('awb_id_origen', 80)->nullable();
            $t->string('awb_numero', 22)->nullable();
            $t->integer('pieza_numero')->nullable();
            $t->integer('peso_kg')->nullable();
            $t->double('largo_cm')->nullable();
            $t->double('ancho_cm')->nullable();
            $t->double('alto_cm')->nullable();
            $t->double('vol_peso_kg')->nullable();
            $t->string('embalaje_tipo', 21)->nullable();
            $t->string('condicion', 20)->nullable();
            $t->string('notas', 31)->nullable();
            $t->string('codigo_barras', 23)->nullable();
            $t->string('almacen_numero', 20)->nullable();
            $t->unsignedBigInteger('wr_id')->nullable()->index('ix_0pbs6h0');
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('creado_por', 44)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('uld_id')->nullable()->index('ix_1m26458');
            $t->string('dist_comentario', 190)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_physical_piezas');
        ProteccionTransiciones::aplicar('av_physical_piezas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('av_tampa_cargo_factura_lineas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1wm3qfd');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('factura_id')->nullable()->index('ix_09pfokt');
            $t->string('awb_numero', 21)->nullable();
            $t->string('destino', 20)->nullable();
            $t->string('fecha', 190)->nullable();
            $t->boolean('fecha_suspicious')->nullable();
            $t->string('base', 20)->nullable();
            $t->string('whs', 20)->nullable();
            $t->integer('totpieces')->nullable();
            $t->integer('totweight')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('av_tampa_cargo_factura_lineas');
        ProteccionTransiciones::aplicar('av_tampa_cargo_factura_lineas', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['av_facturas', 'av_facturas_lineas', 'av_facturas_vuelos', 'av_facturas_manual_cargos', 'av_manifiesto_checks', 'av_manifiesto_checks_flagged_keywords', 'av_manual_cargos', 'av_mercancia_peligrosa_dictionary', 'av_mercancia_peligrosa_dictionary_keywords', 'av_pallet_tags', 'av_pallet_tags_lineas', 'av_physical_piezas', 'av_tampa_cargo_factura_lineas']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
