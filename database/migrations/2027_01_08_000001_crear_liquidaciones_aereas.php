<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * LIQUIDACION AEREA: documento previo a la factura legal que junta los cargos pendientes de UN cliente en UN vuelo (la referencia la llama
 * "factura", una por vuelo+cliente, y se emite sola). Aqui: borrador -> emitida -> cobrada, o anulada con motivo.
 * Corrige defectos de la referencia: #11 la fecha de emision (`emitida_en`) es inmutable (trigger) y la fecha comercial es aparte;
 * #7 una anulada queda "sin reemplazo" hasta que otra liquidacion la reemplaza (`reemplaza_a_id`) o se descartan sus cargos con motivo;
 * #1 cobranza: `aereo_cobros` por liquidacion (la referencia no registra ningun cobro). Notas de credito en `aereo_notas_credito`.
 */
return new class extends Migration
{
    /** Columnas comunes de estado y autoria. */
    private function comunes(Blueprint $t, string $unicoOrigen): void
    {
        $t->foreignId('estado_id')->constrained('estados');
        $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
        $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
        $t->timestamps();
        $t->string('origen_id', 60)->nullable()->unique($unicoOrigen);
    }

    /** Crea las tablas, enlaza los cargos y protege la fecha de emision. */
    public function up(): void
    {
        Schema::create('aereo_liquidaciones', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 20)->nullable()->unique();             // se asigna al emitir (serie de la referencia: C0000031xxx)
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->foreignId('vuelo_id')->nullable()->constrained('aereo_vuelos');
            $t->string('vuelo_numero', 30)->nullable();
            $t->string('aerolinea', 80)->nullable();
            $t->string('facturar_a_nombre', 160)->nullable();
            $t->string('facturar_a_direccion', 255)->nullable();
            $t->string('cuenta_numero', 30)->nullable();
            $t->string('referencia', 160)->nullable();
            $t->decimal('subtotal', 14, 4)->default(0);
            $t->decimal('impuesto', 14, 4)->default(0);
            $t->string('ajuste_clase', 20)->nullable();
            $t->decimal('ajuste_valor', 14, 4)->default(0);
            $t->decimal('ajuste_monto', 14, 4)->default(0);
            $t->string('ajuste_nota', 255)->nullable();
            $t->decimal('redondeo_flete', 14, 4)->nullable();
            $t->decimal('total', 14, 4)->default(0);
            $t->char('moneda', 3)->default('USD');
            $t->date('fecha_comercial')->nullable();                    // la que figura en el documento; editable solo en borrador
            $t->date('vence_el')->nullable();
            $t->string('plazo_etiqueta', 30)->nullable();
            $t->timestamp('emitida_en')->nullable();                    // INMUTABLE una vez puesta (defecto #11)
            $t->timestamp('enviada_en')->nullable();
            $t->timestamp('cobrada_en')->nullable();
            $t->boolean('manual')->default(false);
            $t->text('nota')->nullable();
            $t->string('motivo_anulacion', 255)->nullable();
            $t->foreignId('reemplaza_a_id')->nullable()->constrained('aereo_liquidaciones');
            $this->comunes($t, 'aereo_liquidaciones_origen_unico');
            $t->index(['cliente_id', 'vuelo_id']);
        });
        Schema::create('aereo_notas_credito', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 30)->unique();
            $t->foreignId('liquidacion_id')->constrained('aereo_liquidaciones');
            $t->date('fecha');
            $t->decimal('monto', 14, 4);
            $t->string('motivo', 500);
            $t->string('tipo', 30)->nullable();                         // cliente_pagada, etc. (texto de la referencia)
            $t->string('aplicada_a', 30)->nullable();                   // numero de la liquidacion a la que se aplico el credito
            $t->string('motivo_anulacion', 255)->nullable();
            $this->comunes($t, 'aereo_notas_credito_origen_unico');     // emitida | anulada
        });
        Schema::create('aereo_cobros', function (Blueprint $t) {
            $t->id();
            $t->foreignId('liquidacion_id')->constrained('aereo_liquidaciones');
            $t->date('fecha');
            $t->decimal('monto', 14, 4);
            $t->string('medio', 30);                                    // transferencia, cheque, efectivo, otro
            $t->string('referencia', 80)->nullable();
            $t->string('motivo_anulacion', 255)->nullable();
            $this->comunes($t, 'aereo_cobros_origen_unico');            // vigente | anulado
        });
        Schema::table('aereo_cargos', function (Blueprint $t) {
            $t->foreignId('liquidacion_id')->nullable()->after('factura_origen_id')->constrained('aereo_liquidaciones');
        });
        foreach (['aereo_liquidaciones' => 'aereo_liquidacion', 'aereo_notas_credito' => 'aereo_nota_credito', 'aereo_cobros' => 'aereo_cobro'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
        // Defecto #11: la fecha de emision no se puede cambiar una vez puesta, ni siquiera por SQL directo.
        DB::unprepared("CREATE TRIGGER aereo_liquidaciones_emision_inmutable BEFORE UPDATE ON aereo_liquidaciones FOR EACH ROW
            BEGIN
                IF OLD.emitida_en IS NOT NULL AND NOT (NEW.emitida_en <=> OLD.emitida_en) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La fecha de emision de una liquidacion no se puede modificar.';
                END IF;
            END");
    }

    /** Quita todo (solo desarrollo). */
    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS aereo_liquidaciones_emision_inmutable');
        Schema::table('aereo_cargos', fn (Blueprint $t) => $t->dropConstrainedForeignId('liquidacion_id'));
        foreach (['aereo_cobros', 'aereo_notas_credito', 'aereo_liquidaciones'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
