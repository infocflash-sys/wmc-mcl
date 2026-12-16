<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SCREENING DEL BOOKING: control de seguridad de la carga antes de volar. Un registro por booking con su estado (pendiente,
 * parcial, completo, error), las piezas totales y las verificadas, el detalle de la revision (fecha y hora, ULD, equipo o
 * "phantom screener", representante de MCL) y el certificado como documento con versiones. En la referencia: 637 bookings con
 * estado y 204 con detalle. Nunca se borra: se cambia de estado.
 */
return new class extends Migration
{
    /** Crea la tabla con sus protecciones. */
    public function up(): void
    {
        Schema::create('aereo_screenings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->unique()->constrained('aereo_bookings');
            $t->unsignedInteger('piezas_total')->default(0);
            $t->unsignedInteger('piezas_verificadas')->default(0);
            $t->dateTime('revisado_en')->nullable();                    // fecha y hora de la revision (UTC)
            $t->string('mawb', 24)->nullable();
            $t->string('awb', 24)->nullable();
            $t->string('uld', 40)->nullable();
            $t->unsignedInteger('piezas_revisadas')->nullable();         // piezas del detalle de la revision
            $t->string('equipo_screening', 120)->nullable();             // phantom screener
            $t->string('representante_mcl', 120)->nullable();
            $t->foreignId('estado_id')->constrained('estados');         // pendiente | parcial | completo | error
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 120)->nullable()->unique('uq_aereo_screenings_origen');
        });
        ProteccionSinBorrado::aplicar('aereo_screenings');
        ProteccionTransiciones::aplicar('aereo_screenings', 'screening');
    }

    /** Quita la tabla (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('aereo_screenings');
    }
};
