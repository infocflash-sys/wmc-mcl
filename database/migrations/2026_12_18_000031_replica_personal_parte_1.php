<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Productividad del personal" (11 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('personal_acciones', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0xmyl6l');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('accion', 25)->nullable();
            $t->string('nombre', 26)->nullable()->comment('dato personal');
            $t->string('puesto', 25)->nullable();
            $t->string('posicion_id', 25)->nullable();
            $t->unsignedBigInteger('jefe_id')->nullable()->index('ix_15xnu8z');
            $t->string('esquema', 20)->nullable();
            $t->boolean('feriados')->nullable();
            $t->string('tarifa_centavos', 190)->nullable();
            $t->string('salario_centavos', 190)->nullable();
            $t->unsignedBigInteger('por_uid_id')->nullable()->index('ix_1faxsit');
            $t->string('por_nombre', 22)->nullable()->comment('dato personal');
            $t->dateTime('creado_en', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('resultado_emp_id', 30)->nullable();
            $t->string('resultado_aparato_id', 30)->nullable();
            $t->string('mensaje', 99)->nullable();
            $t->dateTime('procesado_en', 3)->nullable();
            $t->boolean('vencido')->nullable();
            $t->string('pin_nuevo', 190)->nullable();
            $t->string('tipo', 20)->nullable();
            $t->string('dueno_emp_id', 190)->nullable();
            $t->string('emp_id', 30)->nullable();
            $t->unsignedBigInteger('fichaje_id')->nullable()->index('ix_1n3s7lx');
            $t->string('motivo', 77)->nullable();
            $t->unsignedBigInteger('pallet_id')->nullable()->index('ix_1r0jxhr');
            $t->unsignedBigInteger('uld_id')->nullable()->index('ix_09nqrki');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_acciones');
        ProteccionTransiciones::aplicar('personal_acciones', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('personal_aparatos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1fjcr3d');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('nombre', 53)->nullable()->comment('dato personal');
            $t->string('tipo', 20)->nullable();
            $t->string('dueno_emp_id', 30)->nullable();
            $t->boolean('activo')->nullable();
            $t->dateTime('bloqueado_en', 3)->nullable();
            $t->string('bloqueado_motivo', 43)->nullable();
            $t->dateTime('enrolado_en', 3)->nullable();
            $t->string('enrolado_por', 30)->nullable();
            $t->dateTime('ultimo_uso', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_aparatos');
        ProteccionTransiciones::aplicar('personal_aparatos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('personal_bitacora', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0d8fu2r');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('que', 35)->nullable();
            $t->unsignedBigInteger('fichaje_id')->nullable()->index('ix_1moh3uj');
            $t->string('emp_id', 30)->nullable();
            $t->string('nombre', 47)->nullable()->comment('dato personal');
            $t->json('antes')->nullable();
            $t->string('motivo', 167)->nullable();
            $t->string('por', 54)->nullable();
            $t->string('por_uid', 38)->nullable();
            $t->dateTime('cuando', 3)->nullable();
            $t->unsignedBigInteger('uld_id')->nullable()->index('ix_0fr4qwc');
            $t->unsignedBigInteger('pallet_id')->nullable()->index('ix_1j6a48h');
            $t->unsignedBigInteger('reuso_de_id')->nullable()->index('ix_1r3yigh');
            $t->date('reuso_de_dia')->nullable();
            $t->string('reuso_de_nombre', 41)->nullable()->comment('dato personal');
            $t->string('reuso_de_companero_nombre', 41)->nullable()->comment('dato personal');
            $t->string('companero_id', 30)->nullable();
            $t->boolean('companero_mcl')->nullable();
            $t->string('tipo', 20)->nullable();
            $t->string('tamano', 20)->nullable();
            $t->string('via', 20)->nullable();
            $t->string('estado', 20)->nullable();
            $t->integer('distancia_m')->nullable();
            $t->json('despues')->nullable();
            $t->string('rojo', 98)->nullable();
            $t->string('aparato_id', 30)->nullable();
            $t->string('dueno_emp_id', 30)->nullable();
            $t->string('esquema', 20)->nullable();
            $t->string('companero_nombre', 25)->nullable()->comment('dato personal');
            $t->date('semana')->nullable();
            $t->integer('personas')->nullable();
            $t->integer('intento')->nullable();
            $t->unsignedBigInteger('pendiente_id')->nullable()->index('ix_1o6pe8t');
            $t->integer('aparatos_borrados')->nullable();
            $t->date('dia')->nullable();
            $t->integer('ajustes')->nullable();
            $t->date('quincena')->nullable();
            $t->string('ip_bodega', 20)->nullable();
            $t->boolean('ip_bodega_activa')->nullable();
            $t->integer('fichajes_movidos')->nullable();
            $t->json('ven_todos')->nullable();
            $t->string('archivo', 32)->nullable();
            $t->integer('pallets')->nullable();
            $t->date('desde')->nullable();
            $t->date('hasta')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_bitacora');
        ProteccionTransiciones::aplicar('personal_bitacora', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('personal_config', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0bgqz6w');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->integer('margen_max_m')->nullable();
            $t->integer('corte_semana')->nullable();
            $t->string('modo_login', 20)->nullable();
            $t->string('ip_bodega', 20)->nullable();
            $t->json('ven_todos')->nullable();
            $t->double('geocerca_latitud')->nullable();
            $t->double('geocerca_longitud')->nullable();
            $t->integer('geocerca_radio_m')->nullable();
            $t->json('redes_bodega')->nullable();
            $t->boolean('ip_bodega_activa')->nullable();
            $t->dateTime('actualizado_en', 3)->nullable();
            $t->unsignedBigInteger('origen_actualizado_por_id')->nullable()->index('ix_07cbt3s');
            $t->integer('dias_reuso_uld')->nullable();
            $t->integer('montos_bu_peque_o')->nullable();
            $t->integer('montos_bu_regular')->nullable();
            $t->integer('montos_bu_grande')->nullable();
            $t->integer('montos_bd_64')->nullable();
            $t->integer('montos_bd_118')->nullable();
            $t->integer('montos_pap_peque_o')->nullable();
            $t->integer('montos_pap_regular')->nullable();
            $t->integer('montos_pap_grande')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_config');
        ProteccionTransiciones::aplicar('personal_config', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('personal_config_categorias', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_123f3w5');
            $t->string('tipo', 20)->nullable();
            $t->string('tamano', 20)->nullable();
            $t->string('uld', 49)->nullable();
            $t->boolean('activa')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_config_categorias');

        Schema::create('personal_config_tipos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1opzhsm');
            $t->string('origen_id', 20)->nullable();
            $t->string('nombre', 25)->nullable()->comment('dato personal');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_config_tipos');

        Schema::create('personal_config_posiciones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0c6micf');
            $t->string('nombre', 34)->nullable()->comment('dato personal');
            $t->string('origen_id', 34)->nullable();
            $t->boolean('activa')->nullable();
            $t->string('grupo', 20)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_config_posiciones');

        Schema::create('personal_fichajes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1cmjggr');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('emp_id', 30)->nullable();
            $t->string('nombre', 41)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('jefe_id')->nullable()->index('ix_0cz06px');
            $t->string('tipo', 20)->nullable();
            $t->date('dia')->nullable();
            $t->dateTime('server_en', 3)->nullable();
            $t->dateTime('cliente_en', 3)->nullable();
            $t->string('via', 20)->nullable();
            $t->unsignedBigInteger('aparato_id')->nullable()->index('ix_1urwvgx');
            $t->double('latitud')->nullable();
            $t->double('longitud')->nullable();
            $t->integer('precision_m')->nullable();
            $t->integer('distancia_m')->nullable();
            $t->boolean('dentro')->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('motivo_revisar', 77)->nullable();
            $t->string('foto_path', 60)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->boolean('declarada')->nullable();
            $t->unsignedBigInteger('pendiente_id')->nullable()->index('ix_0hw84ed');
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_fichajes');
        ProteccionTransiciones::aplicar('personal_fichajes', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('personal_fichajes_correcciones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1iy53z7');
            $t->string('que', 20)->nullable();
            $t->string('antes', 190)->nullable();
            $t->string('despues', 190)->nullable();
            $t->string('motivo', 77)->nullable();
            $t->unsignedBigInteger('por_uid_id')->nullable()->index('ix_0etc0cr');
            $t->string('por_nombre', 24)->nullable()->comment('dato personal');
            $t->dateTime('cuando', 3)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_fichajes_correcciones');

        Schema::create('personal_intentos', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0uu5g6q');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->bigInteger('desde')->nullable();
            $t->integer('fallos')->nullable();
            $t->bigInteger('desde_hora')->nullable();
            $t->integer('fallos_hora')->nullable();
            $t->bigInteger('ultimo')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_intentos');
        ProteccionTransiciones::aplicar('personal_intentos', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('personal_pallet_valor', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0l1gzvf');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('uld_id')->nullable()->index('ix_1aqi6r8');
            $t->integer('centavos')->nullable();
            $t->date('dia')->nullable();
            $t->unsignedBigInteger('jefe_id')->nullable()->index('ix_0owf4at');
            $t->string('emp_id', 30)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_pallet_valor');
        ProteccionTransiciones::aplicar('personal_pallet_valor', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['personal_acciones', 'personal_aparatos', 'personal_bitacora', 'personal_config', 'personal_config_categorias', 'personal_config_tipos', 'personal_config_posiciones', 'personal_fichajes', 'personal_fichajes_correcciones', 'personal_intentos', 'personal_pallet_valor']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
