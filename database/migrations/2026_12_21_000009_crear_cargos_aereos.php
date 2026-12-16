<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LIQUIDACION PREVIA: los cargos que nacen solos al despachar una guia de un cliente con `cargos_automaticos`.
 * Cada cargo guarda TODO lo que lo explica (tarifa aplicada y su origen, kilos usados, cantidad, minimo, fecha) para que se pueda
 * auditar sin recalcular. Un cargo pendiente espera su factura (vuelo + cliente, modulo de facturacion, al final del plan); si el
 * despacho se deshace el cargo pendiente pasa a "descartado" con motivo (nunca se borra). La base garantiza UN cargo activo por
 * guia + concepto (en la referencia no habia esa garantia y aparecian duplicados).
 */
return new class extends Migration
{
    /** Crea la tabla de cargos con su unicidad y protecciones. */
    public function up(): void
    {
        Schema::create('aereo_cargos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->foreignId('booking_id')->constrained('aereo_bookings');
            $t->foreignId('guia_id')->constrained('aereo_guias');
            $t->foreignId('vuelo_id')->constrained('aereo_vuelos');
            $t->foreignId('concepto_id')->constrained('tarifa_conceptos');
            $t->foreignId('tarifa_cliente_id')->nullable()->constrained('tarifas_cliente');   // la tarifa exacta (version) que se aplico
            $t->string('unidad', 24);
            $t->decimal('cantidad', 14, 3);
            $t->decimal('tarifa', 12, 4);
            $t->decimal('minimo_aplicado', 12, 2)->nullable();                                 // minimo del concepto si se uso en lugar del calculo
            $t->decimal('monto', 14, 2);
            $t->char('moneda', 3)->default('USD');
            $t->decimal('peso_bruto_kg', 12, 3)->nullable();
            $t->decimal('peso_cobrable_kg', 12, 3)->nullable();
            $t->string('base_peso', 10)->nullable();                                           // cobrable | bruto: sobre que peso se calculo
            $t->timestamp('despachado_en');
            $t->unsignedTinyInteger('es_activo')->nullable();                                  // 1 mientras el cargo vale; NULL si se descarto
            $t->string('motivo_descarte', 255)->nullable();
            $t->foreignId('estado_id')->constrained('estados');                                // pendiente | facturado | descartado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->unique(['guia_id', 'concepto_id', 'es_activo'], 'uq_cargo_activo');
            $t->index(['cliente_id', 'estado_id']);
        });
        ProteccionSinBorrado::aplicar('aereo_cargos');
        ProteccionTransiciones::aplicar('aereo_cargos', 'cargo');
    }

    /** Quita la tabla (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('aereo_cargos');
    }
};
