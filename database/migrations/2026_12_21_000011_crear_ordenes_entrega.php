<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ORDEN DE ENTREGA (DO) y SEGUIMIENTO DEL CAMION: la orden que acompana a la carga cuando sale de la bodega hacia la aerolinea, con
 * las guias y ULD que lleva, y el seguimiento por hitos (llegada a MCL, camion cargado, llegada a la aerolinea, puerta asignada,
 * inicio y fin de descarga). En la referencia el seguimiento apuntaba a la DO por un id que en el 39 % de los casos no resolvia;
 * aqui la FK es real (el seguimiento de una DO que no existe no se guarda). Datos personales del chofer (nombre, PIN, patente) y
 * GPS NO se replican (regla del proyecto): solo la empresa de transporte y las horas de cada hito.
 */
return new class extends Migration
{
    /** Crea las cuatro tablas con sus protecciones. */
    public function up(): void
    {
        Schema::create('aereo_ordenes_entrega', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 30)->unique();                          // DO-0001104
            $t->string('metodo_custodia', 20);                           // sello | escolta | vehiculo_cerrado
            $t->string('sello_numero', 40)->nullable();
            $t->string('escolta_nombre', 120)->nullable();
            $t->foreignId('empresa_transporte_id')->nullable()->constrained('empresas_transporte');
            $t->string('agente_mcl', 120)->nullable();
            $t->string('aceptado_para', 60)->nullable();                 // a quien se entrega (ej. CAO)
            $t->string('tipo_screening_ccsf', 30)->nullable();
            $t->string('origen', 30)->nullable();                        // bodega...
            $t->timestamp('fecha')->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // borrador | despachada
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_ordenes_entrega_origen');
        });

        Schema::create('aereo_orden_entrega_guias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('orden_entrega_id')->constrained('aereo_ordenes_entrega');
            $t->foreignId('guia_id')->nullable()->constrained('aereo_guias');   // null si el AWB no se concilio con una guia
            $t->string('awb', 20);
            $t->unsignedInteger('piezas')->nullable();
            $t->decimal('peso_kg', 12, 3)->nullable();
            $t->string('destino', 10)->nullable();
            $t->string('aerolinea', 60)->nullable();
            $t->string('vuelo_numero', 20)->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // activa | inactiva
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('uq_oe_guias_origen');
        });

        Schema::create('aereo_orden_entrega_ulds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('orden_entrega_id')->constrained('aereo_ordenes_entrega');
            $t->string('uld_numero', 30);
            $t->foreignId('uld_id')->nullable()->constrained('aereo_ulds');
            $t->foreignId('estado_id')->constrained('estados');
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('uq_oe_ulds_origen');
        });

        Schema::create('aereo_entregas_seguimiento', function (Blueprint $t) {
            $t->id();
            $t->foreignId('orden_entrega_id')->unique()->constrained('aereo_ordenes_entrega');   // un seguimiento por DO
            $t->string('aerolinea', 60)->nullable();
            $t->timestamp('llegada_mcl_en')->nullable();
            $t->timestamp('camion_cargado_en')->nullable();
            $t->timestamp('llegada_aerolinea_en')->nullable();
            $t->timestamp('puerta_asignada_en')->nullable();
            $t->timestamp('descarga_inicio_en')->nullable();
            $t->timestamp('descarga_fin_en')->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // pendiente | en_curso | completado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_entregas_seg_origen');
        });

        foreach (['aereo_ordenes_entrega' => 'orden_entrega', 'aereo_orden_entrega_guias' => 'orden_entrega_guia', 'aereo_orden_entrega_ulds' => 'orden_entrega_uld', 'aereo_entregas_seguimiento' => 'entrega_seguimiento'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita las tablas (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('aereo_entregas_seguimiento');
        Schema::dropIfExists('aereo_orden_entrega_ulds');
        Schema::dropIfExists('aereo_orden_entrega_guias');
        Schema::dropIfExists('aereo_ordenes_entrega');
    }
};
