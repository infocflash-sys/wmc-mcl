<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * REPLICA DEL MODULO "Integraciones y automatizacion" (1 tablas).
 * Tablas con la informacion de las colecciones de la plataforma de referencia de este modulo.
 * GENERADA por wms/migracion/generar_esquema.mjs a partir del perfilado de la plataforma de referencia: no se edita a mano,
 * se vuelve a generar. Nada se borra nunca (disparador de proteccion en cada tabla).
 */
return new class extends Migration
{
    /** Crea las tablas de este grupo (una por coleccion, mas sus tablas hijas) con proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('integ_workspace_sincronizacion_corridas', function (Blueprint $t) {
            $t->id();
            $t->string('id_origen', 80)->nullable()->unique('uq_0awbv28');   // id del documento en la plataforma de referencia
            $t->unsignedBigInteger('estado_id')->nullable();
            $t->dateTime('cuando', 3)->nullable();
            $t->boolean('prueba_corrida')->nullable();
            $t->unsignedBigInteger('impersonando_id')->nullable()->index('ix_1lcl5pj');
            $t->integer('revisadas')->nullable();
            $t->integer('vivas')->nullable();
            $t->integer('desactivadas')->nullable();
            $t->integer('ya_desactivadas')->nullable();
            $t->integer('admins_salteados')->nullable();
            $t->boolean('tope_alcanzado')->nullable();
            $t->json('bajas')->nullable();
            $t->json('errores')->nullable();
            $t->unsignedBigInteger('creado_por_id')->nullable();
            $t->unsignedBigInteger('actualizado_por_id')->nullable();
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('integ_workspace_sincronizacion_corridas');
        ProteccionTransiciones::aplicar('integ_workspace_sincronizacion_corridas', 'registro_replica');   // estado del registro: activo / inactivo / archivado
    }

    /** Quita las tablas de este grupo en orden inverso (solo para deshacer una instalacion de desarrollo). */
    public function down(): void
    {
        foreach (array_reverse(['integ_workspace_sincronizacion_corridas']) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
