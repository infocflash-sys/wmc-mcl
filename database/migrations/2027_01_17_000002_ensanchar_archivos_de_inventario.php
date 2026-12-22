<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La carga de la foto de produccion del 22/12/2026 recorto dos textos (ruta de almacenaje y nombre de archivo de los documentos de inventario)
 * porque el largo se habia medido sobre una foto anterior. Pasan a texto libre para no perder informacion.
 */
return new class extends Migration
{
    /** Ensancha las dos columnas que recortaban datos. */
    public function up(): void
    {
        Schema::table('almacen_inventory_documentos_archivos', function (Blueprint $t) {
            $t->text('almacenaje_path')->nullable()->change();
            $t->text('nombre_archivo')->nullable()->change();
        });
    }

    /** No se vuelve atras: acortar columnas perderia datos (nada se borra). */
    public function down(): void
    {
    }
};
