<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * La etiqueta de plazo de pago de las liquidaciones de bodega trae textos como "Due on receipt" o "Net 15" ademas de N15: se amplia la columna
 * (sin tocar datos). Migracion nueva porque la anterior ya esta aplicada.
 */
return new class extends Migration
{
    /** Amplia la columna a 30 caracteres. */
    public function up(): void
    {
        DB::statement('ALTER TABLE alm_servicio_liquidaciones MODIFY plazo_etiqueta VARCHAR(30) NULL');
    }

    /** Vuelve a 10 caracteres (solo desarrollo). */
    public function down(): void
    {
        DB::statement('ALTER TABLE alm_servicio_liquidaciones MODIFY plazo_etiqueta VARCHAR(10) NULL');
    }
};
