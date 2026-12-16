<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Los nombres limpios `aereo_manifiestos`, `aereo_splits`, etc. pasan a ser las tablas DISEÑADAS del control de bolsas; la
 * copia de la referencia se llama `*_firebase` (convencion del proyecto, ver YA_MODELADAS en wms/migracion/generar_esquema.mjs).
 *
 * En una base NUEVA las migraciones generadas ya crean los nombres `*_firebase` y esta migracion no hace nada. En una base de
 * desarrollo que ya tenia la replica con los nombres viejos, renombra las cuatro tablas y rehace sus claves foraneas con nombres
 * nuevos (el nombre de una clave foranea es unico en toda la base y chocaria con las de las tablas diseñadas).
 */
return new class extends Migration
{
    /** Nombre viejo => nombre nuevo de cada tabla de replica afectada. */
    private const TABLAS = [
        'aereo_manifiestos' => 'aereo_manifiestos_firebase', 'aereo_manifiestos_bolsas' => 'aereo_manifiestos_firebase_bolsas',
        'aereo_splits' => 'aereo_splits_firebase', 'aereo_split_escaneos' => 'aereo_split_escaneos_firebase',
    ];

    /** Renombra (si hace falta) y recrea las claves foraneas de cada tabla con el nombre nuevo. */
    public function up(): void
    {
        $pendientes = array_filter(self::TABLAS, fn ($nuevo, $viejo) => Schema::hasTable($viejo) && ! Schema::hasTable($nuevo), ARRAY_FILTER_USE_BOTH);
        if (! $pendientes) {
            return;
        }
        $claves = [];
        foreach ($pendientes as $viejo => $nuevo) {
            $claves[$viejo] = $this->clavesDe($viejo);
            foreach ($claves[$viejo] as $c) {
                DB::statement("ALTER TABLE `{$viejo}` DROP FOREIGN KEY `{$c->nombre}`");
            }
        }
        foreach ($pendientes as $viejo => $nuevo) {
            DB::statement("RENAME TABLE `{$viejo}` TO `{$nuevo}`");
        }
        foreach ($pendientes as $viejo => $nuevo) {
            foreach ($claves[$viejo] as $c) {
                $destino = self::TABLAS[$c->destino] ?? $c->destino;
                $nombre = str_replace($viejo, $nuevo, $c->nombre);
                DB::statement("ALTER TABLE `{$nuevo}` ADD CONSTRAINT `{$nombre}` FOREIGN KEY (`{$c->columna}`) REFERENCES `{$destino}` (`{$c->referenciada}`) ON DELETE {$c->al_borrar} ON UPDATE {$c->al_actualizar}");
            }
        }
    }

    /** Claves foraneas que SALEN de la tabla: nombre, columna, tabla y columna de destino y reglas. */
    private function clavesDe(string $tabla): array
    {
        return DB::select(
            'SELECT k.CONSTRAINT_NAME AS nombre, k.COLUMN_NAME AS columna, k.REFERENCED_TABLE_NAME AS destino, k.REFERENCED_COLUMN_NAME AS referenciada, r.DELETE_RULE AS al_borrar, r.UPDATE_RULE AS al_actualizar
             FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
             WHERE k.TABLE_SCHEMA = DATABASE() AND k.TABLE_NAME = ? AND k.REFERENCED_TABLE_NAME IS NOT NULL', [$tabla]
        );
    }

    /** No se revierte: el nombre `*_firebase` es el definitivo de la replica. */
    public function down(): void
    {
        // Intencionalmente vacio.
    }
};
