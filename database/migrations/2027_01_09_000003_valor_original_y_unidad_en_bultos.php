<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Defecto #17 de la referencia (libras y pulgadas convertidas sin dejar traza: 50,8 cm = 20 in): el bulto guarda ademas lo que se TIPEO y su
 * unidad. `peso_kg` y las medidas en cm siguen siendo los valores de calculo; el original permite verificar la conversion.
 */
return new class extends Migration
{
    /** Agrega valor original y unidad. */
    public function up(): void
    {
        Schema::table('aereo_bultos', function (Blueprint $t) {
            $t->decimal('peso_original', 10, 3)->nullable()->after('peso_kg');
            $t->string('peso_unidad', 3)->default('kg')->after('peso_original');
            $t->decimal('largo_original', 9, 3)->nullable()->after('alto_cm');
            $t->decimal('ancho_original', 9, 3)->nullable()->after('largo_original');
            $t->decimal('alto_original', 9, 3)->nullable()->after('ancho_original');
            $t->string('medida_unidad', 3)->default('cm')->after('alto_original');
        });
    }

    /** Quita las columnas. */
    public function down(): void
    {
        Schema::table('aereo_bultos', function (Blueprint $t) {
            $t->dropColumn(['peso_original', 'peso_unidad', 'largo_original', 'ancho_original', 'alto_original', 'medida_unidad']);
        });
    }
};
