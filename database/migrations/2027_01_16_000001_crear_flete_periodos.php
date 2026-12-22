<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * VIGENCIAS SEMANALES DEL FLETE: desde el 17/12/2026 la plataforma de referencia permite registrar, sobre una tarifa de aerolinea,
 * periodos (desde-hasta) con su propia tarifa por kg y recargo de combustible (ej. el mail de LATAM del 15/12). Aqui se guardan
 * los periodos con su estado (vigente | anulada, con motivo). REGLA SIN CONFIRMAR: como el periodo pisa a la tarifa base al
 * cobrar no se pudo demostrar con datos (solo existe 1 periodo y ningun cargo posterior a el), por eso el motor de cargos
 * todavia NO los usa; solo se conserva la informacion.
 */
return new class extends Migration
{
    /** Crea la tabla de periodos con unicidad por origen y proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('aereo_flete_periodos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('flete_tarifa_id')->constrained('aereo_flete_tarifas');
            $t->date('desde');
            $t->date('hasta');
            $t->decimal('tarifa_kg', 10, 4);
            $t->decimal('combustible_kg', 10, 4)->default(0);
            $t->decimal('all_in_kg', 10, 4)->nullable();
            $t->unsignedInteger('ediciones')->default(0);
            $t->string('motivo', 255)->nullable();                              // ej. "Mail de Latam del 15/12"
            $t->foreignId('estado_id')->constrained('estados');                 // vigente | anulada
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_flete_periodos_origen');
        });
        ProteccionSinBorrado::aplicar('aereo_flete_periodos');
        ProteccionTransiciones::aplicar('aereo_flete_periodos', 'flete_periodo');
    }

    /** Quita la tabla (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('aereo_flete_periodos');
    }
};
