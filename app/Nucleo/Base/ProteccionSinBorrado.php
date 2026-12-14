<?php

namespace App\Nucleo\Base;

use Illuminate\Support\Facades\DB;

/**
 * Proteccion A NIVEL DE BASE DE DATOS (PostgreSQL) para la regla "nunca se borra un elemento".
 *
 * Crea triggers que rechazan cualquier DELETE y TRUNCATE (y, si se pide, tambien UPDATE) sobre una tabla,
 * aunque alguien intente borrar con SQL directo, saltandose la aplicacion.
 * Cada modulo nuevo debe llamar `ProteccionSinBorrado::aplicar('mi_tabla')` en su migracion.
 *
 * Nota de produccion: ademas, la aplicacion deberia conectarse con un rol SIN permiso DELETE/TRUNCATE
 * (los triggers cubren ese caso aunque el rol lo tenga, salvo superusuarios que los desactiven).
 */
class ProteccionSinBorrado
{
    /**
     * @param string $tabla         tabla a proteger
     * @param bool   $tambienUpdate true para tablas de solo-agregar (ej. auditoria)
     */
    public static function aplicar(string $tabla, bool $tambienUpdate = false): void
    {
        self::crearFunciones();

        self::crearTrigger($tabla, 'no_delete', 'BEFORE DELETE', 'FOR EACH ROW', 'fn_bloquear_borrado');
        self::crearTrigger($tabla, 'no_truncate', 'BEFORE TRUNCATE', 'FOR EACH STATEMENT', 'fn_bloquear_borrado');

        if ($tambienUpdate) {
            self::crearTrigger($tabla, 'no_update', 'BEFORE UPDATE', 'FOR EACH ROW', 'fn_bloquear_modificacion');
        }
    }

    /** Quita los triggers (solo para revertir una migracion). */
    public static function quitar(string $tabla): void
    {
        foreach (['no_delete', 'no_truncate', 'no_update'] as $sufijo) {
            DB::unprepared("DROP TRIGGER IF EXISTS trg_{$tabla}_{$sufijo} ON {$tabla}");
        }
    }

    /** Funciones PL/pgSQL compartidas por todos los triggers (idempotente). */
    private static function crearFunciones(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_bloquear_borrado() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'No se permite borrar registros: cambie su estado.' USING ERRCODE = 'P0001';
END;
$$;
SQL);
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_bloquear_modificacion() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Este registro es inmutable: no se puede modificar.' USING ERRCODE = 'P0001';
END;
$$;
SQL);
    }

    private static function crearTrigger(string $tabla, string $sufijo, string $momento, string $alcance, string $funcion): void
    {
        $nombre = "trg_{$tabla}_{$sufijo}";
        DB::unprepared("DROP TRIGGER IF EXISTS {$nombre} ON {$tabla}");
        DB::unprepared("CREATE TRIGGER {$nombre} {$momento} ON {$tabla} {$alcance} EXECUTE FUNCTION {$funcion}()");
    }
}
