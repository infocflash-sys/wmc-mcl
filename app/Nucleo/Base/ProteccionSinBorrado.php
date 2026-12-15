<?php

namespace App\Nucleo\Base;

use Illuminate\Support\Facades\DB;

/**
 * Proteccion A NIVEL DE BASE DE DATOS (MariaDB) para la regla "nunca se borra un elemento".
 *
 * Crea triggers que rechazan cualquier DELETE (y, si se pide, tambien UPDATE) sobre una tabla,
 * aunque alguien intente borrar con SQL directo, saltandose la aplicacion.
 * Cada modulo nuevo debe llamar `ProteccionSinBorrado::aplicar('mi_tabla')` en su migracion.
 *
 * LIMITE CONOCIDO: MariaDB no dispara triggers con TRUNCATE ni con DROP TABLE. En produccion la
 * aplicacion debe conectarse con un usuario SIN los privilegios DROP/ALTER (TRUNCATE exige DROP);
 * las migraciones corren con otro usuario. Ver WMS_MCL/CLAUDE.md.
 */
class ProteccionSinBorrado
{
    /**
     * @param string $tabla         tabla a proteger
     * @param bool   $tambienUpdate true para tablas de solo-agregar (ej. auditoria)
     */
    public static function aplicar(string $tabla, bool $tambienUpdate = false): void
    {
        self::crear($tabla, 'DELETE', 'No se permite borrar registros: cambie su estado.');

        if ($tambienUpdate) {
            self::crear($tabla, 'UPDATE', 'Este registro es inmutable: no se puede modificar.');
        }
    }

    /** Quita los triggers (solo para revertir una migracion). */
    public static function quitar(string $tabla): void
    {
        DB::unprepared("DROP TRIGGER IF EXISTS trg_{$tabla}_no_delete");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_{$tabla}_no_update");
    }

    /** Crea el trigger de la tabla que rechaza la operacion (DELETE o UPDATE) con el mensaje indicado. */
    private static function crear(string $tabla, string $operacion, string $mensaje): void
    {
        $nombre = 'trg_' . $tabla . '_no_' . strtolower($operacion);
        DB::unprepared("DROP TRIGGER IF EXISTS {$nombre}");
        // SQLSTATE 45000 = error definido por el usuario; frena la operacion con el mensaje indicado.
        DB::unprepared(
            "CREATE TRIGGER {$nombre} BEFORE {$operacion} ON {$tabla} FOR EACH ROW "
            . "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$mensaje}'"
        );
    }
}
