<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PREPARA LA CONCILIACION de los datos reales de la referencia hacia las tablas diseñadas (clientes, vuelos, bookings,
 * guias, recepciones, bultos y holds).
 *
 * 1) `origen_id`: guarda el id del documento de Firebase del que nacio cada fila. Es unico y permite repetir la
 *    conciliacion sin duplicar nada (idempotente) y trazar cada dato hasta su origen.
 * 2) `aerolineas.codigo_iata` admite nulo: la referencia usa aerolineas/handlers que no tienen codigo IATA (TriStar,
 *    Sunrise, "por definir"...). Los nulos no chocan con el indice unico.
 * 3) Dos bitacoras: `conciliacion_corridas` (cada ejecucion con su resumen) y `conciliacion_pendientes` (cada dato que no
 *    encajo limpio o que se normalizo por una suposicion, con su motivo) para que una persona lo revise. Nunca se borran.
 */
return new class extends Migration
{
    /** Tablas diseñadas que reciben datos reales y por tanto necesitan saber de que documento de origen vienen. */
    private const CON_ORIGEN = ['clientes', 'aereo_vuelos', 'aereo_bookings', 'aereo_guias', 'aereo_recepciones', 'aereo_bultos', 'aereo_holds'];

    /** Agrega `origen_id`, relaja el codigo IATA y crea las bitacoras de la conciliacion. */
    public function up(): void
    {
        foreach (self::CON_ORIGEN as $tabla) {
            Schema::table($tabla, function (Blueprint $t) use ($tabla) {
                $t->string('origen_id', 120)->nullable()->unique("uq_{$tabla}_origen");
            });
        }

        // Las aerolineas sin codigo IATA son validas en la referencia (handlers, agentes de carga).
        DB::statement('ALTER TABLE aerolineas MODIFY codigo_iata VARCHAR(3) NULL');

        Schema::create('conciliacion_corridas', function (Blueprint $t) {
            $t->id();
            $t->string('modo', 12);                                  // ensayo (se deshace) | definitiva
            $t->dateTime('iniciada_en');
            $t->dateTime('terminada_en')->nullable();
            $t->json('resumen')->nullable();                         // filas creadas / ya existentes / pendientes por tabla
            $t->timestamps();
        });

        Schema::create('conciliacion_pendientes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('corrida_id')->constrained('conciliacion_corridas');
            $t->string('entidad', 40);                               // vuelo, booking, guia, recepcion, bulto, hold, aerolinea...
            $t->string('origen_id', 120)->nullable();                // documento de Firebase afectado
            $t->string('motivo', 60);                                // codigo corto: fecha_normalizada, destino_inferido, huerfano...
            $t->text('detalle')->nullable();                         // valor original y decision tomada
            $t->timestamps();
            $t->index(['entidad', 'motivo'], 'ix_pendientes_entidad_motivo');
        });

        foreach (['conciliacion_corridas', 'conciliacion_pendientes'] as $tabla) {
            ProteccionSinBorrado::aplicar($tabla);
        }
    }

    /** Deshace los cambios (solo desarrollo): las bitacoras se eliminan junto con la tabla. */
    public function down(): void
    {
        foreach (['conciliacion_pendientes', 'conciliacion_corridas'] as $tabla) {
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
        foreach (self::CON_ORIGEN as $tabla) {
            Schema::table($tabla, fn (Blueprint $t) => $t->dropUnique("uq_{$tabla}_origen"));
            Schema::table($tabla, fn (Blueprint $t) => $t->dropColumn('origen_id'));
        }
    }
};
