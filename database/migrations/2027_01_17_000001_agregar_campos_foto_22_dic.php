<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La actualizacion de produccion del 22/12/2026 (piezas fisicas y corridas del sincronizador) trajo dos campos nuevos:
 * el ULD de origen de una pieza fisica y la cuenta de problemas "a revisar" por corrida del sincronizador de planillas.
 * Se agregan como columnas propias para que la replica siga cubriendo el 100 % de los campos de MCL.
 */
return new class extends Migration
{
    /** Agrega las dos columnas (con guardas: en una base nueva pueden haber nacido ya con la tabla). */
    public function up(): void
    {
        if (! Schema::hasColumn('aereo_bultos_firebase', 'uld_id_origen')) {
            Schema::table('aereo_bultos_firebase', fn (Blueprint $t) => $t->string('uld_id_origen', 80)->nullable());
        }
        if (! Schema::hasColumn('integ_hoja_sincronizacion_corridas', 'issues_por_estado_revisar')) {
            Schema::table('integ_hoja_sincronizacion_corridas', fn (Blueprint $t) => $t->integer('issues_por_estado_revisar')->nullable());
        }
    }

    /** No se vuelve atras: quitar columnas perderia datos (nada se borra). */
    public function down(): void
    {
    }
};
