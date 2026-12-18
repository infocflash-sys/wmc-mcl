<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * COBRANZA: el RECIBO es el comprobante con que un cliente paga (pedido del usuario 2026-12-18; la referencia no registra ninguna cobranza aerea).
 * Un recibo tiene uno o mas medios de pago (`cc_recibo_pagos`) y se reparte entre facturas (`cc_recibo_imputaciones`); lo que no se imputa queda
 * "a cuenta" (pago libre) y igual baja el saldo del cliente. Cada imputacion genera un cobro de la liquidacion aerea (`aereo_cobros.recibo_id`),
 * asi el estado de la factura (emitida -> cobrada) sigue teniendo una sola fuente de verdad. Un recibo no se borra: se anula con motivo.
 */
return new class extends Migration
{
    /** Columnas comunes de estado y autoria. */
    private function comunes(Blueprint $t): void
    {
        $t->foreignId('estado_id')->constrained('estados');
        $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
        $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
        $t->timestamps();
    }

    /** Crea recibos, medios de pago, imputaciones y el enlace desde los cobros. */
    public function up(): void
    {
        Schema::create('cc_recibos', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 20)->unique();
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->date('fecha');
            $t->decimal('total', 14, 4);                                // suma de los medios de pago
            $t->string('moneda', 3)->default('USD');
            $t->string('observaciones', 500)->nullable();
            $t->string('motivo_anulacion', 255)->nullable();
            $this->comunes($t);                                          // vigente | anulado
            $t->index(['cliente_id', 'fecha']);
        });
        Schema::create('cc_recibo_pagos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recibo_id')->constrained('cc_recibos');
            $t->string('medio', 30);                                    // transferencia, cheque, efectivo, otro
            $t->decimal('monto', 14, 4);
            $t->string('referencia', 80)->nullable();                   // nro de operacion o de cheque
            $this->comunes($t);                                          // vigente | anulado
        });
        Schema::create('cc_recibo_imputaciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recibo_id')->constrained('cc_recibos');
            $t->foreignId('liquidacion_id')->constrained('aereo_liquidaciones');
            $t->foreignId('cobro_id')->constrained('aereo_cobros');
            $t->decimal('monto', 14, 4);
            $this->comunes($t);                                          // vigente | anulado
        });
        Schema::table('aereo_cobros', function (Blueprint $t) {
            $t->foreignId('recibo_id')->nullable()->after('liquidacion_id')->constrained('cc_recibos');
        });
        foreach (['cc_recibos' => 'cc_recibo', 'cc_recibo_pagos' => 'cc_recibo_pago', 'cc_recibo_imputaciones' => 'cc_recibo_imputacion'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita todo (solo desarrollo). */
    public function down(): void
    {
        Schema::table('aereo_cobros', fn (Blueprint $t) => $t->dropConstrainedForeignId('recibo_id'));
        foreach (['cc_recibo_imputaciones', 'cc_recibo_pagos', 'cc_recibos'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
