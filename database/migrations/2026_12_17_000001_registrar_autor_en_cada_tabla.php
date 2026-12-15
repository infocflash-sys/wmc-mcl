<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * QUIEN Y CUANDO EN CADA TABLA DE ACCION.
 * Cada tabla de negocio (las que tienen `estado_id`, mas `estados` y `estado_transiciones`) suma:
 *   creado_por_id       usuario que dio de alta el registro            (junto con `created_at`: cuando)
 *   actualizado_por_id  usuario que hizo el ultimo cambio de verdad    (junto con `updated_at`: cuando)
 * NULL significa "el sistema" (carga inicial, consola). Los completa el rasgo Auditable en cada alta/cambio; el detalle
 * completo (antes/despues, IP, motivo) sigue en `auditoria_movimientos`, que es la fuente de verdad y de la que se rellenan
 * los datos que ya existian.
 * Evolutivo: la migracion toma las tablas de la base; toda tabla nueva con estado_id debe incluir estas dos columnas.
 */
return new class extends Migration
{
    private function tablas(): array
    {
        $conEstado = DB::table('information_schema.COLUMNS')->whereRaw('TABLE_SCHEMA = DATABASE()')->where('COLUMN_NAME', 'estado_id')->pluck('TABLE_NAME')->all();

        return array_values(array_unique([...$conEstado, 'estados', 'estado_transiciones']));
    }

    public function up(): void
    {
        foreach ($this->tablas() as $tabla) {
            if (Schema::hasColumn($tabla, 'creado_por_id')) {
                continue;
            }
            Schema::table($tabla, function (Blueprint $t) {
                $t->unsignedBigInteger('creado_por_id')->nullable();
                $t->unsignedBigInteger('actualizado_por_id')->nullable();
                $t->foreign('creado_por_id')->references('id')->on('usuarios');
                $t->foreign('actualizado_por_id')->references('id')->on('usuarios');
            });

            // Relleno de lo ya existente desde la bitacora (quien lo creo y quien lo toco por ultima vez).
            DB::statement("UPDATE `{$tabla}` x JOIN auditoria_movimientos a ON a.entidad = '{$tabla}' AND a.entidad_id = x.id AND a.evento = 'crear' SET x.creado_por_id = a.usuario_id");
            DB::statement("UPDATE `{$tabla}` x JOIN auditoria_movimientos a ON a.id = (SELECT MAX(b.id) FROM auditoria_movimientos b WHERE b.entidad = '{$tabla}' AND b.entidad_id = x.id AND b.evento IN ('crear', 'modificar', 'cambio_estado')) SET x.actualizado_por_id = a.usuario_id");
        }
    }

    public function down(): void
    {
        foreach ($this->tablas() as $tabla) {
            if (! Schema::hasColumn($tabla, 'creado_por_id')) {
                continue;
            }
            Schema::table($tabla, function (Blueprint $t) {
                $t->dropForeign(['creado_por_id']);
                $t->dropForeign(['actualizado_por_id']);
                $t->dropColumn(['creado_por_id', 'actualizado_por_id']);
            });
        }
    }
};
