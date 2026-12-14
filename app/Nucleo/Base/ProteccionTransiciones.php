<?php

namespace App\Nucleo\Base;

use Illuminate\Support\Facades\DB;

/**
 * Valida en la BASE DE DATOS que un cambio de `estado_id` este permitido por `estado_transiciones`.
 *
 * Regla: si la entidad tiene transiciones declaradas, solo se acepta pasar de un estado a otro
 * si existe esa fila; si no tiene ninguna declarada, el estado es libre (no se valida).
 * Cada modulo nuevo llama `ProteccionTransiciones::aplicar('mi_tabla', 'mi_entidad')` en su migracion.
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
    -- Solo se valida cuando el estado realmente cambia (<=> compara tambien NULL).
    IF NOT (NEW.estado_id <=> OLD.estado_id) THEN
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
}
