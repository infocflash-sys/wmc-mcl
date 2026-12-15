<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ENSANCHA 4 COLUMNAS de la replica que quedaron cortas al cargar la coleccion COMPLETA de Firebase.
 * El esquema se midio sobre el cache parcial (3.000 documentos); al bajar todo aparecieron valores mas largos
 * (18 filas se habrian recortado). Pasan a TEXT para no perder informacion. Las mismas columnas figuran en
 * `FORZAR_TEXTO` de wms/migracion/generar_esquema.mjs, asi una regeneracion del esquema las crea ya anchas.
 */
return new class extends Migration
{
    /** Tablas y columnas a ensanchar. */
    private const COLUMNAS = [
        'mant_deletion_bitacora' => 'motivo',
        'integ_hoja_sincronizacion_alertas' => 'vuelo_numero',
        'aereo_bultos_firebase' => 'notas',
        'av_awb_bitacoras' => 'awb_numero',
    ];

    /** Cambia cada columna a TEXT (admite nulos, como el resto de la replica). */
    public function up(): void
    {
        foreach (self::COLUMNAS as $tabla => $columna) {
            Schema::table($tabla, fn (Blueprint $t) => $t->text($columna)->nullable()->change());
        }
    }

    /** No se vuelve a achicar: hacerlo recortaria datos reales. */
    public function down(): void
    {
        // Intencionalmente vacio.
    }
};
