<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Screening y K9" (2 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('screening_k9_facturas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0eb3uym');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('para', 20)->nullable();
            $t->string('archivo_path', 84)->nullable();
            $t->string('archivo_nombre', 50)->nullable()->comment('dato personal');
            $t->unsignedBigInteger('subida_por_id')->nullable()->index('ix_1wy0k7q');
            $t->dateTime('subida_en', 3)->nullable();
            $t->dateTime('leyendo_desde', 3)->nullable();
            $t->double('suma')->nullable();
            $t->integer('lineas_con_dudas')->nullable();
            $t->string('estado', 20)->nullable();
            $t->string('numero', 20)->nullable();
            $t->date('periodo_desde')->nullable();
            $t->date('periodo_hasta')->nullable();
            $t->json('meses')->nullable();
            $t->unsignedBigInteger('duplicada_de_id')->nullable()->index('ix_0njidrl');
            $t->string('error', 190)->nullable();
            $t->string('cliente', 27)->nullable();
            $t->date('fecha')->nullable();
            $t->json('dudas')->nullable();
            $t->decimal('total', 18, 4)->nullable();
            $t->dateTime('leida_en', 3)->nullable();
            $t->string('ia_modelo', 27)->nullable();
            $t->string('analizar_motivo', 33)->nullable();
            $t->dateTime('analizar_pedido', 3)->nullable();
            $t->json('analisis')->nullable();
            $t->string('tipo_doc', 20)->nullable();
            $t->unsignedBigInteger('espera_correccion_por_id')->nullable()->index('ix_074pg0g');
            $t->dateTime('espera_correccion_en', 3)->nullable();
            $t->string('reclamo_antes', 190)->nullable();
            $t->integer('version')->nullable();
            $t->string('motivo_anulacion', 66)->nullable();
            $t->unsignedBigInteger('revisada_por_id')->nullable()->index('ix_1r6vom9');
            $t->dateTime('revisada_en', 3)->nullable();
            $t->string('reclamo', 190)->nullable();
            $t->string('reemplazada_por', 190)->nullable();
            $t->string('reemplaza_a', 190)->nullable();
            $t->boolean('final')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_facturas');
        ProteccionTransiciones::aplicar('screening_k9_facturas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('screening_k9_facturas_lineas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('padre_id')->index('ix_0xeybxp');
            $t->integer('n')->nullable();
            $t->date('fecha')->nullable();
            $t->string('producto', 39)->nullable();
            $t->string('descripcion', 123)->nullable();
            $t->string('tipo', 20)->nullable();
            $t->double('cantidad')->nullable();
            $t->integer('tarifa')->nullable();
            $t->decimal('monto', 18, 4)->nullable();
            $t->json('franjas')->nullable();
            $t->json('dudas')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('screening_k9_facturas_lineas');
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['screening_k9_facturas', 'screening_k9_facturas_lineas']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
