<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "otros" (2 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('otros_sub_lineas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_1slpde0');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->integer('linea_orden')->nullable();
            $t->string('embalaje_tipo', 20)->nullable();
            $t->boolean('has_baterias_litio')->nullable();
            $t->boolean('is_mercancia_peligrosa')->nullable();
            $t->integer('cantidad')->nullable();
            $t->double('largo_cm')->nullable();
            $t->double('ancho_cm')->nullable();
            $t->double('alto_cm')->nullable();
            $t->double('cbm')->nullable();
            $t->double('peso_kg')->nullable();
            $t->string('location', 20)->nullable();
            $t->string('remarks', 66)->nullable();
            $t->json('foto_urls')->nullable();
            $t->string('po_ref', 20)->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('otros_sub_lineas');
        ProteccionTransiciones::aplicar('otros_sub_lineas', 'registro_replica');   // estado del registro: activo / inactivo / archivado

        Schema::create('otros_sub_sku_lineas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_134vcsa');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->string('vin', 27)->nullable();
            $t->string('sku', 25)->nullable();
            $t->json('foto_urls')->nullable();
            $t->integer('case_pack')->nullable();
            $t->integer('recibido_cantidad')->nullable();
            $t->integer('unidades')->nullable();
            $t->integer('cajas')->nullable();
            $t->integer('embalaje_diff')->nullable();
            $t->integer('embalaje_cantidad')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('otros_sub_sku_lineas');
        ProteccionTransiciones::aplicar('otros_sub_sku_lineas', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['otros_sub_lineas', 'otros_sub_sku_lineas']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
