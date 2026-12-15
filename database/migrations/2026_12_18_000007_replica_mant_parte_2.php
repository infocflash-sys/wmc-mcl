<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Mantenimiento y auditoria" (6 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('mant_respaldo_express_linea', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_02xkiqz');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('awb_1st_leg', 20)->nullable();
            $t->string('awb_2nd_leg', 20)->nullable();
            $t->unsignedBigInteger('vuelo_id')->nullable()->index('ix_0af6ge4')->comment('referencia parcial (7 % de los ids existe)');
            $t->string('vuelo_id_origen', 80)->nullable();
            $t->string('vuelo_numero', 34)->nullable();
            $t->string('estado', 20)->nullable();
            $t->json('documentos_doc_ccsf_archivos')->nullable();
            $t->string('screening_estado', 20)->nullable();
            $t->integer('screening_piezas_total')->nullable();
            $t->string('onhand_fecha', 190)->nullable();
            $t->string('dropped_off_fecha_hora', 190)->nullable();
            $t->string('import_1f_archivos', 190)->nullable();
            $t->string('import_release_archivos', 190)->nullable();
            $t->string('import_pago_archivos', 190)->nullable();
            $t->string('comentarios_mcl', 190)->nullable();
            $t->string('holds', 190)->nullable();
            $t->dateTime('backed_up_en', 3)->nullable();
            $t->json('screening_events')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_respaldo_express_linea');
        ProteccionTransiciones::aplicar('mant_respaldo_express_linea', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('mant_uld_returns_correccion_bitacora', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0kjxwbb');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->text('motivo')->nullable();
            $t->integer('comprobantes')->nullable();
            $t->integer('ulds_agregados')->nullable();
            $t->integer('sin_rastro')->nullable();
            $t->unsignedBigInteger('called_por_id')->nullable()->index('ix_0q3tcic');
            $t->boolean('is_mcl')->nullable();
            $t->dateTime('creado_en_ts', 3)->nullable();
            $t->integer('quedan_en_verde')->nullable();
            $t->integer('quedan_en_ambar')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_uld_returns_correccion_bitacora');
        ProteccionTransiciones::aplicar('mant_uld_returns_correccion_bitacora', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('mant_uld_returns_correccion_bitacora_fren_1nmhwl', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_04bf4mx');
            $t->unsignedBigInteger('id_id')->nullable()->index('ix_1xfb3x2');
            $t->string('archivo', 54)->nullable();
            $t->integer('tenia')->nullable();
            $t->integer('quedaria')->nullable();
            $t->integer('declarado')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_uld_returns_correccion_bitacora_fren_1nmhwl');

        Schema::create('mant_uld_returns_correccion_bitacora_detalle', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_19ppe09');
            $t->unsignedBigInteger('id_id')->nullable()->index('ix_1kbymiu');
            $t->string('archivo', 57)->nullable();
            $t->json('agregados')->nullable();
            $t->integer('declarado')->nullable();
            $t->integer('guardados')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_uld_returns_correccion_bitacora_detalle');

        Schema::create('mant_uld_returns_subido_en_bitacora', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0yztdic');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->text('motivo')->nullable();
            $t->integer('comprobantes_rellenados')->nullable();
            $t->integer('ya_tenian')->nullable();
            $t->integer('sin_create_hora')->nullable();
            $t->boolean('returned_en_intacto')->nullable();
            $t->unsignedBigInteger('called_por_id')->nullable()->index('ix_040s8sn');
            $t->boolean('is_mcl')->nullable();
            $t->dateTime('creado_en_ts', 3)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_uld_returns_subido_en_bitacora');
        ProteccionTransiciones::aplicar('mant_uld_returns_subido_en_bitacora', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('mant_uld_returns_subido_en_bitacora_fecha_11ca6p', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_183b7nd');
            $t->unsignedBigInteger('id_id')->nullable()->index('ix_0vyb97a');
            $t->date('papel')->nullable();
            $t->dateTime('subida', 3)->nullable();
            $t->integer('ulds')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('mant_uld_returns_subido_en_bitacora_fecha_11ca6p');
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['mant_respaldo_express_linea', 'mant_uld_returns_correccion_bitacora', 'mant_uld_returns_correccion_bitacora_fren_1nmhwl', 'mant_uld_returns_correccion_bitacora_detalle', 'mant_uld_returns_subido_en_bitacora', 'mant_uld_returns_subido_en_bitacora_fecha_11ca6p']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
