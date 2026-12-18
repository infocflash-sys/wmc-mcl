<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Las direcciones de cliente de la referencia son un solo texto libre (sin ciudad ni pais separados). Para cargarlas tal cual, sin inventar
 * la ciudad ni el pais, esas dos columnas pasan a admitir vacio; lo que se carga a mano sigue pidiendolos desde la pantalla.
 */
return new class extends Migration
{
    /** Ciudad y pais pasan a ser opcionales. */
    public function up(): void
    {
        DB::statement('ALTER TABLE cliente_direcciones MODIFY ciudad VARCHAR(80) NULL');
        DB::statement('ALTER TABLE cliente_direcciones MODIFY pais_codigo CHAR(2) NULL');
    }

    /** Vuelve a obligatorias (solo desarrollo; falla si hay filas sin dato). */
    public function down(): void
    {
        DB::statement('ALTER TABLE cliente_direcciones MODIFY ciudad VARCHAR(80) NOT NULL');
        DB::statement('ALTER TABLE cliente_direcciones MODIFY pais_codigo CHAR(2) NOT NULL');
    }
};
