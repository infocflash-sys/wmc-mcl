<?php

namespace App\Nucleo\Base;

use Illuminate\Support\Facades\DB;

/**
 * Valida en la BASE DE DATOS que un cambio de `estado_id` este permitido por `estado_transiciones`.
 *
 * Regla: si la entidad tiene transiciones declaradas, solo se acepta pasar de un estado a otro
 * si existe esa fila (y esta activa); si no tiene ninguna declarada, el estado es libre (no se valida).
 * Cada modulo nuevo llama `ProteccionTransiciones::aplicar('mi_tabla', 'mi_entidad')` en su migracion.
 *
 * EXCEPCION CONTROLADA: la variable de sesion @wms_correccion = 1 deja pasar el cambio. Solo la fija
 * ServicioCorrecciones (forzado de estado con permiso, motivo y punto de no retorno) dentro de una transaccion y la
 * vuelve a cero al terminar. Quien ya tiene acceso directo a la base puede fijarla, pero eso es acceso privilegiado.
 */
class ProteccionTransiciones
{
    public static function aplicar(string $tabla, string $entidad): void
    {
        $nombre = "trg_{$tabla}_transicion";
        DB::unprepared("DROP TRIGGER IF EXISTS {$nombre}");

        // El cuerpo compuesto (BEGIN..END) se envia entero: PDO no necesita DELIMITER.
        DB::unprepared(<<<SQL
CREATE TRIGGER {$nombre} BEFORE UPDATE ON {$tabla} FOR EACH ROW
BEGIN
    -- Solo se valida cuando el estado realmente cambia (<=> compara tambien NULL) y no hay un forzado autorizado.
    IF NOT (NEW.estado_id <=> OLD.estado_id) AND COALESCE(@wms_correccion, 0) <> 1 THEN
        -- Solo si la entidad tiene alguna transicion declarada...
        IF EXISTS (SELECT 1 FROM estado_transiciones WHERE entidad = '{$entidad}')
           -- ...y entonces el par origen->destino debe estar entre las permitidas.
           AND NOT EXISTS (
                SELECT 1 FROM estado_transiciones
                WHERE entidad = '{$entidad}'
                  AND estado_origen_id = OLD.estado_id
                  AND estado_destino_id = NEW.estado_id
                  AND activa = 1) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transicion de estado no permitida';
        END IF;
    END IF;
END
SQL);
    }

    public static function quitar(string $tabla): void
    {
        DB::unprepared("DROP TRIGGER IF EXISTS trg_{$tabla}_transicion");
    }

    /** Regenera TODOS los triggers de transicion existentes con la definicion actual (la entidad se lee del trigger viejo). */
    public static function regenerarTodas(): void
    {
        $triggers = DB::select("SELECT EVENT_OBJECT_TABLE AS tabla, ACTION_STATEMENT AS cuerpo FROM information_schema.TRIGGERS
                                WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg\\_%\\_transicion'");
        foreach ($triggers as $t) {
            if (preg_match("/entidad = '([a-z_]+)'/", $t->cuerpo, $m)) {
                self::aplicar($t->tabla, $m[1]);
            }
        }
    }
}
