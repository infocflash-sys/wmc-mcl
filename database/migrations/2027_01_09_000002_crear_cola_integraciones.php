<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Defecto #16 de la referencia (integraciones fragiles: lector de mails con invalid_grant, 277 screenings sin match, 78 av_sync_error, todo sin
 * reintento ni dueno): COLA UNICA de tareas de integracion. Cada fallo se encola con su error, se reintenta con espera creciente y, agotados los
 * intentos, pasa a resolucion manual con responsable y motivo. Nunca se borra: se resuelve o se descarta con motivo.
 */
return new class extends Migration
{
    /** Crea la cola y sus protecciones. */
    public function up(): void
    {
        Schema::create('integracion_cola', function (Blueprint $t) {
            $t->id();
            $t->string('integracion', 40);                          // lector_mail, screening, sync_avianca, ...
            $t->string('referencia', 120);                          // que se intentaba procesar (AWB, mensaje, vuelo...)
            $t->text('ultimo_error')->nullable();
            $t->unsignedSmallInteger('intentos')->default(0);
            $t->unsignedSmallInteger('max_intentos')->default(5);
            $t->timestamp('proximo_intento_en')->nullable();        // null = ya no se reintenta solo
            $t->string('motivo_resolucion', 255)->nullable();
            $t->foreignId('estado_id')->constrained('estados');
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->unique(['integracion', 'referencia'], 'integracion_cola_unica');
        });
        ProteccionSinBorrado::aplicar('integracion_cola');
        ProteccionTransiciones::aplicar('integracion_cola', 'integracion_tarea');
    }

    /** Quita la cola. */
    public function down(): void
    {
        Schema::dropIfExists('integracion_cola');
    }
};
