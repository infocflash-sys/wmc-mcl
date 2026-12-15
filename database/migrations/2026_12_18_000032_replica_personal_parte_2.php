<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Productividad del personal" (9 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('personal_pallets', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0642xip');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->unsignedBigInteger('uld_id')->nullable()->index('ix_0hwas2m');
            $t->unsignedBigInteger('reuso_de_id')->nullable()->index('ix_12jocxv');
            $t->date('reuso_de_dia')->nullable();
            $t->string('reuso_de_nombre', 41)->nullable()->comment('dato personal');
            $t->string('reuso_de_companero_nombre', 41)->nullable()->comment('dato personal');
            $t->string('emp_id', 30)->nullable();
            $t->string('nombre', 41)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('jefe_id')->nullable()->index('ix_1m5y4fj');
            $t->string('companero_id', 30)->nullable();
            $t->string('companero_nombre', 41)->nullable()->comment('dato personal');
            $t->boolean('companero_mcl')->nullable();
            $t->json('participantes')->nullable();
            $t->string('tipo', 20)->nullable();
            $t->string('tamano', 20)->nullable();
            $t->string('solo_de', 30)->nullable();
            $t->date('dia')->nullable();
            $t->json('fotos')->nullable();
            $t->string('cargado_por', 20)->nullable();
            $t->string('estado', 20)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->json('validacion')->nullable();
            $t->string('solo_rechazado', 190)->nullable();
            $t->string('foto_path', 60)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_pallets');
        ProteccionTransiciones::aplicar('personal_pallets', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('personal_pallets_correcciones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_13avurt');
            $t->string('que', 23)->nullable();
            $t->string('antes', 98)->nullable();
            $t->string('despues', 35)->nullable();
            $t->string('motivo', 117)->nullable();
            $t->unsignedBigInteger('por_uid_id')->nullable()->index('ix_1spx7dt');
            $t->string('por_nombre', 22)->nullable()->comment('dato personal');
            $t->dateTime('cuando', 3)->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_pallets_correcciones');

        Schema::create('personal_pendientes', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1lm6xtp');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('emp_id', 30)->nullable();
            $t->string('nombre', 40)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('jefe_id')->nullable()->index('ix_1bjpzhf');
            $t->date('dia')->nullable();
            $t->unsignedBigInteger('entrada_id')->nullable()->index('ix_1l055hi');
            $t->dateTime('entrada_en', 3)->nullable();
            $t->unsignedBigInteger('salida_id')->nullable()->index('ix_02yaucd');
            $t->dateTime('salida_declarada', 3)->nullable();
            $t->dateTime('creado_en', 3)->nullable();
            $t->dateTime('vence_en', 3)->nullable();
            $t->dateTime('avisos_nuevo', 3)->nullable();
            $t->dateTime('avisos_recordatorio', 3)->nullable();
            $t->dateTime('avisos_vencido', 3)->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('resuelto_por', 22)->nullable();
            $t->unsignedBigInteger('resuelto_por_uid_id')->nullable()->index('ix_1bobfqx');
            $t->dateTime('resuelto_en', 3)->nullable();
            $t->string('motivo', 33)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_pendientes');
        ProteccionTransiciones::aplicar('personal_pendientes', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('personal_productividad_semanas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_12m2dt3');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->date('lunes')->nullable();
            $t->date('inicio')->nullable();
            $t->date('fin')->nullable();
            $t->integer('total_cent')->nullable();
            $t->string('liquidada_por', 25)->nullable();
            $t->unsignedBigInteger('liquidada_por_uid_id')->nullable()->index('ix_19vrcp4');
            $t->dateTime('liquidada_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_productividad_semanas');
        ProteccionTransiciones::aplicar('personal_productividad_semanas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('personal_productividad_semanas_filas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0s2iee1');
            $t->string('emp_id', 30)->nullable();
            $t->string('nombre', 41)->nullable()->comment('dato personal');
            $t->integer('pallets')->nullable();
            $t->integer('porcategoria_bu_regular')->nullable();
            $t->integer('porcategoria_bd_64')->nullable();
            $t->integer('porcategoria_bu_peque_o')->nullable();
            $t->integer('porcategoria_pap_regular')->nullable();
            $t->integer('porcategoria_bd_118')->nullable();
            $t->integer('porcategoria_pap_peque_o')->nullable();
            $t->json('porsemana')->nullable();
            $t->integer('cent_pallets')->nullable();
            $t->integer('cent_ajustes')->nullable();
            $t->integer('cent_total')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_productividad_semanas_filas');

        Schema::create('personal_productividad_semanas_emisiones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0jfc0hw');
            $t->string('por', 25)->nullable();
            $t->unsignedBigInteger('por_uid_id')->nullable()->index('ix_07j2zvw');
            $t->dateTime('en', 3)->nullable();
            $t->integer('total_cent')->nullable();
            $t->integer('personas')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_productividad_semanas_emisiones');

        Schema::create('personal_quincenas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_16ibsqj');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->date('inicio')->nullable();
            $t->date('fin')->nullable();
            $t->json('semanas')->nullable();
            $t->date('semana_pago')->nullable();
            $t->integer('total_cent')->nullable();
            $t->string('liquidada_por', 22)->nullable();
            $t->unsignedBigInteger('liquidada_por_uid_id')->nullable()->index('ix_0w9tk9g');
            $t->dateTime('liquidada_en', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_quincenas');
        ProteccionTransiciones::aplicar('personal_quincenas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('personal_quincenas_filas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1rm15ad');
            $t->string('emp_id', 30)->nullable();
            $t->string('nombre', 41)->nullable()->comment('dato personal');
            $t->integer('pallets')->nullable();
            $t->integer('porcategoria_bu_grande')->nullable();
            $t->integer('porcategoria_bd_118')->nullable();
            $t->integer('porcategoria_bu_regular')->nullable();
            $t->integer('porcategoria_bu_peque_o')->nullable();
            $t->integer('porcategoria_bd_64')->nullable();
            $t->json('porsemana')->nullable();
            $t->integer('cent_pallets')->nullable();
            $t->integer('cent_ajustes')->nullable();
            $t->integer('cent_total')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_quincenas_filas');

        Schema::create('personal_quincenas_emisiones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_1xwweoo');
            $t->string('por', 22)->nullable();
            $t->unsignedBigInteger('por_uid_id')->nullable()->index('ix_1u3emsw');
            $t->dateTime('en', 3)->nullable();
            $t->integer('total_cent')->nullable();
            $t->integer('personas')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('personal_quincenas_emisiones');
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['personal_pallets', 'personal_pallets_correcciones', 'personal_pendientes', 'personal_productividad_semanas', 'personal_productividad_semanas_filas', 'personal_productividad_semanas_emisiones', 'personal_quincenas', 'personal_quincenas_filas', 'personal_quincenas_emisiones']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
