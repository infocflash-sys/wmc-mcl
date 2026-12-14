<?php

use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permite ADMINISTRAR el catalogo de estados y la maquina de estados desde pantalla (sin seeders):
 *  - `estados.es_sistema`: lo declaro el codigo (el programa lo usa por su codigo): se puede renombrar pero no desactivar.
 *  - `estados.activo`: un estado desactivado no se ofrece para elementos nuevos ni para nuevas transiciones
 *    (los elementos que ya estan en ese estado siguen alli). Nunca se borra.
 *  - `estados.descripcion`: texto de ayuda.
 *  - `estado_transiciones.activa`: una transicion desactivada deja de permitirse (aplicacion Y base de datos).
 * Los triggers de validacion de TODAS las tablas con estado se regeneran para que ignoren las transiciones inactivas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estados', function (Blueprint $tabla) {
            $tabla->boolean('es_sistema')->default(false)->after('es_final');
            $tabla->boolean('activo')->default(true)->after('es_sistema');
            $tabla->string('descripcion', 255)->nullable()->after('nombre');
        });
        DB::table('estados')->update(['es_sistema' => true]);   // todo lo existente lo declaro el codigo

        Schema::table('estado_transiciones', function (Blueprint $tabla) {
            $tabla->boolean('activa')->default(true)->after('requiere_motivo');
        });

        // Regenera cada trigger `trg_<tabla>_transicion` (el que hoy existe) con la nueva condicion `activa = 1`.
        $triggers = DB::select("SELECT TRIGGER_NAME AS nombre, EVENT_OBJECT_TABLE AS tabla, ACTION_STATEMENT AS cuerpo
                                FROM information_schema.TRIGGERS
                                WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg\\_%\\_transicion'");
        foreach ($triggers as $t) {
            if (preg_match("/entidad = '([a-z_]+)'/", $t->cuerpo, $m)) {
                ProteccionTransiciones::aplicar($t->tabla, $m[1]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('estado_transiciones', fn (Blueprint $tabla) => $tabla->dropColumn('activa'));
        Schema::table('estados', fn (Blueprint $tabla) => $tabla->dropColumn(['es_sistema', 'activo', 'descripcion']));
    }
};
