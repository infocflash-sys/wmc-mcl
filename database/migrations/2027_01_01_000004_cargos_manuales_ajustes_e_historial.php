<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CARGOS: LO QUE LA PRODUCCION DE MCL TAMBIEN HACE CON ELLOS. Ademas de nacer solos al despachar, un cargo puede (a) agregarse a mano,
 * incluso por vuelo y sin guia (los `MANUAL_*` de la referencia), (b) recuperarse si faltaba (`manual_recovery`), (c) tener su tarifa
 * ajustada a mano conservando la original, y (d) quedar exonerado del minimo con motivo. Tambien se guarda la factura de origen para
 * enlazar el historial importado cuando exista el modulo de facturacion. Booking y guia pasan a ser opcionales (cargo de vuelo).
 */
return new class extends Migration
{
    /** Agrega las columnas y relaja guia/booking. */
    public function up(): void
    {
        Schema::table('aereo_cargos', function (Blueprint $t) {
            $t->unsignedBigInteger('booking_id')->nullable()->change();
            $t->unsignedBigInteger('guia_id')->nullable()->change();
            $t->unsignedBigInteger("vuelo_id")->nullable()->change();                      // los cargos manuales de vuelo (MANUAL_*) y los de vuelos que ya no existen en la referencia no tienen vuelo
            $t->string("referencia", 60)->nullable()->after("vuelo_id");                    // id del vuelo de la referencia cuando no hay vuelo propio (MANUAL_...)
            $t->string('origen', 12)->default('auto')->after('cliente_id');               // auto | manual | recuperado | historico
            $t->decimal('tarifa_original', 12, 4)->nullable()->after('tarifa');            // la tarifa antes del ajuste manual
            $t->string('ajuste_motivo', 255)->nullable()->after('tarifa_original');
            $t->timestamp('ajustado_en')->nullable()->after('ajuste_motivo');
            $t->boolean('minimo_exonerado')->default(false)->after('minimo_aplicado');
            $t->string('minimo_exonerado_motivo', 255)->nullable()->after('minimo_exonerado');
            $t->string('factura_origen_id', 40)->nullable()->after('motivo_descarte');    // id de la factura en la referencia (se enlaza al facturar)
            $t->string('origen_id', 80)->nullable()->unique('uq_cargos_origen')->after('factura_origen_id');
        });
    }

    /** Quita las columnas (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::table('aereo_cargos', function (Blueprint $t) {
            $t->dropUnique('uq_cargos_origen');
            $t->dropColumn("referencia");
            $t->dropColumn(['origen', 'tarifa_original', 'ajuste_motivo', 'ajustado_en', 'minimo_exonerado', 'minimo_exonerado_motivo', 'factura_origen_id', 'origen_id']);
        });
    }
};
