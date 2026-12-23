<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SPLIT DE GUIAS Y NUMERO DE WAREHOUSE (replica de las funciones `onBookingSplitChanged` y `onBookingGuiasChanged` de MCL).
 *  - Guia partida: el padre (`es_split`) y sus hijas (`split_desde_id` = guia padre). Padre e hija pueden estar en el mismo
 *    booking o en dos (guia suelta).
 *  - Recepcion: `numero_warehouse` (WR, 10 digitos; en MCL lo da el contador `air_warehouse_sequence`), `split_repartido_en`
 *    (marca de que ya se repartio: no se repite) y `creada_desde_split_de_id` (para encontrar y deshacer lo creado por el reparto).
 * El WR de las recepciones ya conciliadas se completa desde la copia de MCL (`aereo_recepciones_firebase.almacen_numero`).
 */
return new class extends Migration
{
    /** Agrega las columnas y completa el WR de lo ya conciliado. */
    public function up(): void
    {
        Schema::table('aereo_guias', function (Blueprint $t) {
            $t->foreignId('split_desde_id')->nullable()->after('booking_id')->constrained('aereo_guias');
            $t->boolean('es_split')->default(false)->after('split_desde_id');
        });
        Schema::table('aereo_recepciones', function (Blueprint $t) {
            $t->char('numero_warehouse', 10)->nullable()->unique()->after('guia_id');
            $t->dateTime('split_repartido_en')->nullable();
            $t->foreignId('creada_desde_split_de_id')->nullable()->constrained('aereo_recepciones');
        });
        // WR ya asignados en MCL (se guardan con 10 digitos); solo se copia si es unico, para no romper la restriccion.
        DB::statement("update aereo_recepciones r join aereo_recepciones_firebase f on f.registro_principal_id = r.id
            set r.numero_warehouse = lpad(f.almacen_numero, 10, '0')
            where f.almacen_numero regexp '^[0-9]+$' and (select count(*) from aereo_recepciones_firebase g where g.almacen_numero = f.almacen_numero and g.registro_principal_id is not null) = 1");
    }

    /** Evolutivo: no se revierte (las columnas nuevas son nulas y no molestan). */
    public function down(): void
    {
    }
};
