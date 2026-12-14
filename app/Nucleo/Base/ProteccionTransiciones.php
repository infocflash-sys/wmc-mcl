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
        self::crearFuncion();

        $nombre = "trg_{$tabla}_transicion";
        DB::unprepared("DROP TRIGGER IF EXISTS {$nombre} ON {$tabla}");
        // El nombre de la entidad viaja como argumento del trigger (TG_ARGV[0]).
        DB::unprepared(
            "CREATE TRIGGER {$nombre} BEFORE UPDATE OF estado_id ON {$tabla} "
            . "FOR EACH ROW EXECUTE FUNCTION fn_validar_transicion_estado('{$entidad}')"
        );
    }

    public static function quitar(string $tabla): void
    {
        DB::unprepared("DROP TRIGGER IF EXISTS trg_{$tabla}_transicion ON {$tabla}");
    }

    /** Funcion PL/pgSQL compartida por todos los triggers de transicion (idempotente). */
    private static function crearFuncion(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_validar_transicion_estado() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    v_entidad text := TG_ARGV[0];
BEGIN
    IF NEW.estado_id IS DISTINCT FROM OLD.estado_id THEN
        -- Solo se valida si la entidad tiene alguna transicion declarada...
        IF EXISTS (SELECT 1 FROM estado_transiciones WHERE entidad = v_entidad)
           -- ...y entonces el par origen->destino debe estar entre las permitidas.
           AND NOT EXISTS (
                SELECT 1 FROM estado_transiciones
                WHERE entidad = v_entidad
                  AND estado_origen_id = OLD.estado_id
                  AND estado_destino_id = NEW.estado_id) THEN
            RAISE EXCEPTION 'Transicion de estado no permitida para %.', v_entidad USING ERRCODE = 'P0001';
        END IF;
    END IF;
    RETURN NEW;
END;
$$;
SQL);
    }
}
