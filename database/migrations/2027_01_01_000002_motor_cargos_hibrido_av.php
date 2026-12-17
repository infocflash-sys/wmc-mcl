<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MOTOR DE CARGOS: CLIENTES "HIBRIDOS AV". En la produccion de MCL, a los clientes con `hybrid_av_enabled` la carga de Avianca se maneja en
 * el modulo AV: no se les emite el cargo compuesto BUILD UP + K9 + DROP OFF y en su lugar salen lineas propias (HANDLING LOOSE, ALL IN...,
 * o la marca "NOT HANDLED BY MCL" en cero). Se agrega la bandera al cliente y, al concepto, si se bloquea o es exclusivo de ese caso y si
 * se emite aunque valga cero (la marca).
 */
return new class extends Migration
{
    /** Agrega las columnas. */
    public function up(): void
    {
        Schema::table('clientes_facturacion', fn (Blueprint $t) => $t->boolean('hibrido_av')->default(false)->after('madera_aplica_a'));
        Schema::table('tarifa_conceptos', function (Blueprint $t) {
            $t->string('en_av', 7)->nullable()->after('precedencia');                 // bloquea: no se emite en carga Avianca de un hibrido | solo: se emite unicamente en ese caso
            $t->boolean('emite_en_cero')->default(false)->after('en_av');             // la linea sale aunque su importe sea 0 (marca de "no manejado")
        });
    }

    /** Quita las columnas (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::table('tarifa_conceptos', fn (Blueprint $t) => $t->dropColumn(['en_av', 'emite_en_cero']));
        Schema::table('clientes_facturacion', fn (Blueprint $t) => $t->dropColumn('hibrido_av'));
    }
};
