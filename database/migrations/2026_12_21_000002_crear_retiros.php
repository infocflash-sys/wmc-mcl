<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * RETIROS (ordenes de retiro, "PU" en la referencia): MCL manda a una empresa de transporte a retirar carga en la bodega de
 * una aerolinea o handler (WFS, LATAM, NAS...) y llevarla a su bodega de Doral. Cada orden lleva un numero propio (PU-0000114),
 * la empresa, el agente de MCL, de donde se retira, adonde se entrega, la fecha y hora y las LINEAS (cliente, AWB, pallet/PMC,
 * piezas y peso). En la referencia hay 226 (47 completas y 179 en borrador).
 *
 * Reglas propias: nunca se borra (la orden se cancela con motivo y la linea se anula con motivo); el numero sale de la numeracion
 * atomica `retiro`; `origen_id` enlaza con el documento de Firebase para repetir la conciliacion sin duplicar.
 * Datos personales del chofer (nombre, PIN, cola GPS) NO se modelan aqui: quedan fuera por la regla del proyecto hasta que el usuario autorice su tratamiento.
 */
return new class extends Migration
{
    /** Crea las dos tablas con sus protecciones de no-borrado y de transiciones. */
    public function up(): void
    {
        Schema::create('aereo_retiros', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 20)->unique();                         // PU-0000114: lo otorga la numeracion `retiro`
            $t->string('empresa_transporte', 120)->nullable();           // quien retira (CO-Transportation, GEO Transport...)
            $t->string('agente_mcl', 120)->nullable();                   // empleado de MCL responsable
            $t->string('ubicacion_retiro', 160)->nullable();             // de donde se retira (WFS, LATAM, NAS...)
            $t->string('ubicacion_entrega', 255)->nullable();            // adonde se lleva (bodega de MCL)
            $t->dateTime('retiro_programado_en')->nullable();            // UTC
            $t->text('notas')->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // borrador | completo | cancelado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 120)->nullable()->unique('uq_aereo_retiros_origen');
            $t->index('retiro_programado_en');
        });

        Schema::create('aereo_retiro_lineas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('retiro_id')->constrained('aereo_retiros');
            $t->foreignId('cliente_id')->nullable()->constrained('clientes');   // null si el nombre de la referencia no coincide con un cliente
            $t->string('cliente_texto', 160)->nullable();                        // nombre tal como se escribio
            $t->string('awb', 24)->nullable();                                   // tal como se escribio (con guion)
            $t->char('awb_normalizado', 11)->nullable();                         // 11 digitos si es valido
            $t->string('pmc', 40)->nullable();                                   // pallet o tipo de carga (LOOSE, PMC...)
            $t->unsignedInteger('piezas')->default(0);
            $t->decimal('peso_kg', 12, 3)->default(0);
            $t->string('aerolinea_texto', 80)->nullable();
            $t->string('recogido_por', 120)->nullable();                         // quien retiro en la aerolinea
            $t->string('entregado_por', 120)->nullable();                        // quien entrego en la bodega
            $t->string('orden_trabajo', 60)->nullable();                         // work order del handler
            $t->foreignId('estado_id')->constrained('estados');                  // vigente | anulada
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 140)->nullable()->unique('uq_aereo_retiro_lineas_origen');
            $t->index('awb_normalizado');
        });
        DB::statement('ALTER TABLE aereo_retiro_lineas ADD CONSTRAINT chk_retiro_linea_medidas CHECK (peso_kg >= 0)');

        foreach (['aereo_retiros' => 'retiro', 'aereo_retiro_lineas' => 'retiro_linea'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Deshace la migracion (solo desarrollo). */
    public function down(): void
    {
        foreach (['aereo_retiro_lineas', 'aereo_retiros'] as $tabla) {
            ProteccionTransiciones::quitar($tabla);
            ProteccionSinBorrado::quitar($tabla);
            Schema::dropIfExists($tabla);
        }
    }
};
