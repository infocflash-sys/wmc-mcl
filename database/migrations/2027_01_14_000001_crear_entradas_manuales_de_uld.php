<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENTRADAS MANUALES DE ULD: en la plataforma de referencia, cuando una ULD a devolver no esta armada en el sistema, se carga a mano
 * con su codigo, la aerolinea duena de la ULD y, a veces, el cliente y el AWB (coleccion `uld_manual_entries`). Aqui queda una
 * fila por ULD cargada a mano, enlazada a la ULD de la devolucion cuando existe. Nada se borra: se marca como anulada.
 */
return new class extends Migration
{
    /** Crea la tabla con unicidad por origen y proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('aereo_uld_entradas_manuales', function (Blueprint $t) {
            $t->id();
            $t->string('uld_numero', 30)->index();                          // codigo de la ULD tal como se tipeo (normalizado)
            $t->string('aerolinea', 60)->nullable();                        // aerolinea duena de la ULD
            $t->string('cliente_nombre', 80)->nullable();                   // cliente de la carga (si se informo)
            $t->string('awb', 30)->nullable();                              // guia aerea (si se informo)
            $t->timestamp('cargada_en')->nullable();                        // cuando se cargo a mano (hora de la referencia, UTC)
            $t->foreignId('devolucion_uld_id')->nullable()->constrained('aereo_uld_devolucion_ulds');
            $t->foreignId('estado_id')->constrained('estados');             // vigente | anulada
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 50)->nullable()->unique('uq_uld_entman_origen');
        });
        ProteccionSinBorrado::aplicar('aereo_uld_entradas_manuales');
        ProteccionTransiciones::aplicar('aereo_uld_entradas_manuales', 'uld_entrada_manual');
    }

    /** Quita la tabla (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('aereo_uld_entradas_manuales');
    }
};
