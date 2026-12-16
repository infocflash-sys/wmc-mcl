<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ALMACEN: DESPACHO EN CONTENEDOR. La carga de varios recibos (WR) sale de la bodega en un contenedor con un booking de la naviera.
 * Flujo: reservado (booking creado, recibos reservados) -> salido (gate out con contenedor y sello; sus recibos pasan a despachados);
 * una reserva se cancela con motivo y libera los recibos. Los recibos del despacho van en una tabla propia (no en una lista de texto).
 * No se replican nombre, licencia ni patente del chofer/camion. Tablas `alm_` (las `almacen_*` son el volcado de la referencia).
 */
return new class extends Migration
{
    /** Crea despachos, sus recibos y las piezas leidas al cargar. */
    public function up(): void
    {
        Schema::create('alm_despachos', function (Blueprint $t) {
            $t->id();
            $t->string('booking_numero', 40)->unique();
            $t->string('contenedor_tamano', 6)->nullable();              // 20 | 40 | 40HC | LCL
            $t->string('naviera', 60)->nullable();
            $t->foreignId('empresa_transporte_id')->nullable()->constrained('empresas_transporte');
            $t->timestamp('programado_en')->nullable();
            $t->string('tipo_carga_manipulacion', 20)->nullable();       // forklift, manual...
            $t->boolean('drayage')->default(false);
            $t->boolean('mercancia_peligrosa')->default(false);
            $t->boolean('carga_parcial')->default(false);
            $t->unsignedInteger('total_cantidad')->nullable();
            $t->decimal('total_cbm', 12, 4)->nullable();
            $t->decimal('total_peso_kg', 12, 3)->nullable();
            $t->string('contenedor_numero', 30)->nullable();
            $t->string('sello_numero', 40)->nullable();
            $t->string('bol_numero', 40)->nullable();
            $t->timestamp('salida_en')->nullable();                      // gate out
            $t->string('facturacion', 12)->nullable();                   // pending | invoiced (como figuraba; la facturacion real va en su modulo)
            $t->string('motivo_cancelacion', 255)->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // reservado | salido | cancelado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_alm_despachos_origen');
        });

        Schema::create('alm_despacho_recibos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('despacho_id')->constrained('alm_despachos');
            $t->foreignId('recibo_id')->constrained('alm_recibos');
            $t->foreignId('estado_id')->constrained('estados');          // activo | inactivo (se saco del despacho)
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('uq_alm_desp_rec_origen');
            $t->unique(['despacho_id', 'recibo_id'], 'uq_alm_despacho_recibo');
        });

        Schema::create('alm_despacho_piezas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('despacho_id')->constrained('alm_despachos');
            $t->foreignId('recibo_id')->nullable()->constrained('alm_recibos');
            $t->unsignedInteger('pieza_numero')->nullable();
            $t->string('po_numero', 80)->nullable();
            $t->timestamp('cargada_en')->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // cargada
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_alm_desp_piezas_origen');
        });

        foreach (['alm_despachos' => 'alm_despacho', 'alm_despacho_recibos' => 'alm_despacho_recibo', 'alm_despacho_piezas' => 'alm_despacho_pieza'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita las tablas (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('alm_despacho_piezas');
        Schema::dropIfExists('alm_despacho_recibos');
        Schema::dropIfExists('alm_despachos');
    }
};
