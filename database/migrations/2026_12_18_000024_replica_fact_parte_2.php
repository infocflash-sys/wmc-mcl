<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Facturacion aerea" (6 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('fact_freight_tarifas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1hd2j1o');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('aerolinea', 20)->nullable();
            $t->string('destino', 20)->nullable();
            $t->string('vuelo_tipo', 20)->nullable();
            $t->decimal('tarifa_per_kg', 18, 4)->nullable();
            $t->integer('minimo_per_awb')->nullable();
            $t->boolean('activo')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('origen_creado_por_id')->nullable()->index('ix_1agea0l');
            $t->string('cargo_tipo', 23)->nullable();
            $t->integer('premium_per_kg')->nullable();
            $t->unsignedBigInteger('origen_actualizado_por_id')->nullable()->index('ix_0hz4fvg');
            $t->double('all_in_per_kg')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->decimal('combustible_recargo_per_kg', 18, 4)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_freight_tarifas');
        ProteccionTransiciones::aplicar('fact_freight_tarifas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('fact_profiles', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0rn5rzm');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_055zpek');
            $t->string('cliente_nombre', 22)->nullable()->comment('dato personal');
            $t->string('empresa_legal_nombre', 27)->nullable()->comment('dato personal');
            $t->string('facturacion_direccion', 50)->nullable()->comment('dato personal');
            $t->string('cuenta_numero', 20)->nullable();
            $t->string('impuesto_id', 20)->nullable();
            $t->integer('pago_plazo_dias')->nullable();
            $t->string('pago_plazo_etiqueta', 20)->nullable();
            $t->string('pago_plazo_desde', 20)->nullable();
            $t->json('aerolinea_excepciones')->nullable();
            $t->json('habilitado_manual_tarifas')->nullable();
            $t->json('contactos')->nullable();
            $t->boolean('cargo_visibility_habilitado')->nullable();
            $t->string('observaciones', 20)->nullable();
            $t->boolean('activo')->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_profiles');
        ProteccionTransiciones::aplicar('fact_profiles', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('fact_profiles_automatico_cargos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1v9wr2z');
            $t->string('nombre', 20)->nullable()->comment('dato personal');
            $t->string('descripcion', 20)->nullable();
            $t->integer('tarifa')->nullable();
            $t->string('unidad', 20)->nullable();
            $t->string('minimo_cargo', 190)->nullable();
            $t->string('condicion', 20)->nullable();
            $t->boolean('activo')->nullable();
            $t->integer('sort_orden')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_profiles_automatico_cargos');

        Schema::create('fact_tarifa_cierre', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1p0vkja');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_1knihup');
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_1u7ypeg');
            $t->string('vuelo_numero', 20)->nullable();
            $t->string('cliente_nombre', 29)->nullable()->comment('dato personal');
            $t->string('descripcion', 37)->nullable();
            $t->decimal('tarifa_anterior', 18, 4)->nullable();
            $t->decimal('tarifa_nuevo', 18, 4)->nullable();
            $t->decimal('tarifa_calculado', 18, 4)->nullable();
            $t->integer('cantidad')->nullable();
            $t->double('exacto')->nullable();
            $t->decimal('monto_anterior', 18, 4)->nullable();
            $t->decimal('monto_nuevo', 18, 4)->nullable();
            $t->unsignedBigInteger('por_id')->nullable()->index('ix_0or50yx');
            $t->dateTime('cuando', 3)->nullable();
            $t->string('motivo', 28)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_tarifa_cierre');
        ProteccionTransiciones::aplicar('fact_tarifa_cierre', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('fact_tarifa_cliente_excepciones', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1pnbend');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable()->index('ix_1bctuiv');
            $t->string('cliente_nombre', 22)->nullable()->comment('dato personal');
            $t->string('aerolinea', 190)->nullable();
            $t->unsignedBigInteger('tarifa_id')->nullable()->index('ix_0sd891u')->comment('referencia parcial (75 % de los ids existe)');
            $t->string('tarifa_id_origen', 80)->nullable();
            $t->string('tarifa_nombre', 44)->nullable()->comment('dato personal');
            $t->string('category', 24)->nullable();
            $t->string('unidad', 20)->nullable();
            $t->decimal('precio', 18, 4)->nullable();
            $t->integer('minimo_cargo')->nullable();
            $t->boolean('activo')->nullable();
            $t->boolean('is_custom')->nullable();
            $t->string('remarks', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_tarifa_cliente_excepciones');
        ProteccionTransiciones::aplicar('fact_tarifa_cliente_excepciones', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('fact_tarifa_tarifario', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1w5ve2p');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('nombre', 36)->nullable()->comment('dato personal');
            $t->string('category', 25)->nullable();
            $t->string('unidad', 27)->nullable();
            $t->decimal('precio', 18, 4)->nullable();
            $t->string('moneda', 20)->nullable();
            $t->integer('minimo_cargo')->nullable();
            $t->integer('free_periodo_dias')->nullable();
            $t->integer('included_cantidad')->nullable();
            $t->integer('overage_precio')->nullable();
            $t->boolean('activo')->nullable();
            $t->integer('sort_orden')->nullable();
            $t->string('remarks', 33)->nullable();
            $t->json('cliente_excepciones')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('fact_tarifa_tarifario');
        ProteccionTransiciones::aplicar('fact_tarifa_tarifario', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['fact_freight_tarifas', 'fact_profiles', 'fact_profiles_automatico_cargos', 'fact_tarifa_cierre', 'fact_tarifa_cliente_excepciones', 'fact_tarifa_tarifario']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
