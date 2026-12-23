<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Completa el numero de warehouse (WR) de las recepciones ya conciliadas de MCL. La migracion anterior intento unir por
 * `registro_principal_id`, que en la copia de MCL esta vacio; la union correcta es por el identificador de origen
 * (`aereo_recepciones.origen_id` = `aereo_recepciones_firebase.id_origen`). Solo copia WR unicos y no pisa uno ya asignado.
 * Despues sube el contador `warehouse` por encima del mayor WR existente para que los nuevos no choquen.
 */
return new class extends Migration
{
    /** Copia los WR por origen y reubica el contador. */
    public function up(): void
    {
        DB::statement("update aereo_recepciones r join aereo_recepciones_firebase f on f.id_origen = r.origen_id
            set r.numero_warehouse = lpad(f.almacen_numero, 10, '0')
            where r.numero_warehouse is null and f.almacen_numero regexp '^[0-9]+\$'
              and (select count(*) from aereo_recepciones_firebase g where g.almacen_numero = f.almacen_numero) = 1");
        $mayor = (int) DB::table('aereo_recepciones')->max(DB::raw('cast(numero_warehouse as unsigned)'));
        DB::table('numeraciones')->where('codigo', 'warehouse')->where('siguiente_numero', '<=', $mayor)->update(['siguiente_numero' => $mayor + 1]);
    }

    /** Evolutivo: no se revierte. */
    public function down(): void
    {
    }
};
