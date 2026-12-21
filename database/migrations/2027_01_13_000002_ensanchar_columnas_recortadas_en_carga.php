<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La carga con la foto de produccion del 21/12/2026 recorto 49 textos porque dos columnas quedaron cortas
 * (el largo se habia medido sobre una foto anterior). Pasan a texto libre para no perder informacion.
 */
return new class extends Migration
{
    /** Ensancha las dos columnas que recortaban datos. */
    public function up(): void
    {
        Schema::table('aereo_bookings_firebase', fn (Blueprint $t) => $t->text('screening_details_uld')->nullable()->change());
        Schema::table('screening_dryrun_diag', fn (Blueprint $t) => $t->text('asunto')->nullable()->change());
    }

    /** No se vuelve atras: acortar columnas perderia datos (nada se borra). */
    public function down(): void
    {
    }
};
