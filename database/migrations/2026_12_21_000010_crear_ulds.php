<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ARMADO DE ULD (build up): los contenedores/pallets aereos que se arman para un vuelo. En la referencia la ULD guardaba sus guias
 * como una lista de texto (`awb_numbers[]`); aqui es relacional: una ULD de un vuelo y de un tipo (con tara y peso maximo), y una
 * tabla de guias cargadas en ella. Quitar una guia = pasar su fila a "inactiva" (nada se borra) y la base impide la misma guia
 * activa dos veces en una ULD. El peso bruto de la ULD (guias + tara) no puede superar el maximo del tipo (lo valida el modelo).
 */
return new class extends Migration
{
    /** Crea tipos de ULD, ULDs y sus guias con unicidad y protecciones. */
    public function up(): void
    {
        Schema::create('aereo_uld_tipos', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 10);                                    // PMC, PAG, PAJ, PLA, PQA, FQA...
            $t->string('cubierta', 10);                                  // MD (main deck) | LD (lower deck) | ESP (especial)
            $t->unsignedInteger('peso_maximo_kg');
            $t->unsignedInteger('tara_kg');
            $t->foreignId('estado_id')->constrained('estados');          // activo | inactivo
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_uld_tipos_origen');
            $t->unique(['codigo', 'cubierta'], 'uq_uld_tipo');
        });

        Schema::create('aereo_ulds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vuelo_id')->constrained('aereo_vuelos');
            $t->foreignId('uld_tipo_id')->constrained('aereo_uld_tipos');
            $t->string('numero', 30);                                    // ej. PMC12345AV
            $t->string('destino', 10)->nullable();
            $t->decimal('peso_bruto_manual_kg', 10, 1)->nullable();      // peso pesado en balanza, si difiere del calculado
            $t->string('notas', 500)->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // abierta | cerrada
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_ulds_origen');
            $t->unique(['vuelo_id', 'numero'], 'uq_uld_vuelo_numero');
        });

        Schema::create('aereo_uld_guias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('uld_id')->constrained('aereo_ulds');
            $t->foreignId('guia_id')->constrained('aereo_guias');
            $t->unsignedInteger('piezas')->nullable();
            $t->decimal('peso_kg', 10, 3)->nullable();
            $t->unsignedTinyInteger('es_activa')->nullable();            // 1 mientras esta cargada; NULL si se quito
            $t->foreignId('estado_id')->constrained('estados');          // activa | inactiva
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('uq_uld_guias_origen');
            $t->unique(['uld_id', 'guia_id', 'es_activa'], 'uq_uld_guia_activa');
        });

        foreach (['aereo_uld_tipos' => 'uld_tipo', 'aereo_ulds' => 'uld', 'aereo_uld_guias' => 'uld_guia'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita las tablas (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('aereo_uld_guias');
        Schema::dropIfExists('aereo_ulds');
        Schema::dropIfExists('aereo_uld_tipos');
    }
};
