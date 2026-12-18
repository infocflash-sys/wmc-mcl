<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Defecto #14 de la referencia (datos de prueba mezclados con produccion: clientes TEST, TEST1...): el cliente de prueba se MARCA y los
 * tableros y reportes de negocio lo dejan afuera, en vez de borrarlo (nunca se borra) o de mezclarlo con los reales.
 */
return new class extends Migration
{
    /** Agrega la marca al maestro de clientes. */
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $t) {
            $t->boolean('es_prueba')->default(false)->after('nombre');
        });
    }

    /** Quita la marca. */
    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $t) {
            $t->dropColumn('es_prueba');
        });
    }
};
