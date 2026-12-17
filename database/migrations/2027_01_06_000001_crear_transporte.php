<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TRANSPORTE TERCERIZADO: proveedores de camion (COT, GEO, "lo trae el cliente"), su tarifa con vigencia, la cola de choferes que se
 * anuncian en la bodega (vence sola a las 3 h), las llegadas registradas (QR o manual) y las facturas del proveedor con sus lineas.
 * Tablas `trp_` (las `transp_*` son el volcado de la referencia y no se tocan). Nada se borra: todo cambia de estado.
 * Datos personales: NO se modelan el documento ni la licencia del chofer; el nombre y la patente de la cola son opcionales y la
 * conciliacion NO los trae (regla de datos personales del proyecto).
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

    /** Crea las tablas y las protege contra borrado. */
    public function up(): void
    {
        Schema::create('trp_proveedores', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 20)->unique();                         // COT, GEO, CLIENTE
            $t->string('nombre', 120);
            $t->boolean('cobra')->default(true);                        // "Lo trae el cliente" no cobra
            $t->boolean('retiro_por_defecto')->default(false);          // el proveedor al que van los retiros si no se indica otro
            $this->comunes($t, 'trp_proveedores_origen_unico');
        });
        Schema::create('trp_proveedor_alias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('proveedor_id')->constrained('trp_proveedores');
            $t->string('alias', 80);                                    // como aparece escrito en la carga ("CO", "GEO & P"...)
            $this->comunes($t, 'trp_proveedor_alias_origen_unico');
            $t->unique(['proveedor_id', 'alias']);
        });
        Schema::create('trp_tarifas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('proveedor_id')->constrained('trp_proveedores');
            $t->string('codigo', 30);                                   // COT-2026-10-19
            $t->string('modo', 10);                                     // semanal | viaje
            $t->date('vigente_desde');
            $t->date('vigente_hasta')->nullable();
            $t->string('nota', 255)->nullable();
            $this->comunes($t, 'trp_tarifas_origen_unico');
            $t->unique(['proveedor_id', 'codigo']);
        });
        Schema::create('trp_tarifa_reglas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tarifa_id')->constrained('trp_tarifas');
            $t->string('clave', 40);                                    // fijo_semanal, camion_adicional_dia, viaje_fuera_horario, loose_kg, bup...
            $t->decimal('valor', 14, 4);
            $this->comunes($t, 'trp_tarifa_reglas_origen_unico');
            $t->unique(['tarifa_id', 'clave']);
        });
        Schema::create('trp_cola_choferes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('proveedor_id')->nullable()->constrained('trp_proveedores');
            $t->string('chofer_nombre', 80)->nullable();                // opcional; la historia de MCL no se importa
            $t->dateTime('anunciado_en');
            $t->dateTime('vence_en');                                   // anunciado_en + 3 h: pasada la hora, vence sola
            $t->foreignId('orden_entrega_id')->nullable()->constrained('aereo_ordenes_entrega');
            $this->comunes($t, 'trp_cola_choferes_origen_unico');       // esperando | vinculada | vencida
            $t->index(['estado_id', 'vence_en']);
        });
        Schema::create('trp_llegadas', function (Blueprint $t) {
            $t->id();
            $t->date('dia');
            $t->string('hora', 5)->nullable();
            $t->foreignId('proveedor_id')->nullable()->constrained('trp_proveedores');
            $t->string('equipo', 10)->nullable();                       // bup | loose | flat
            $t->string('origen', 10);                                   // qr | manual
            $t->unsignedInteger('distancia_m')->nullable();             // distancia a la bodega al registrar por QR
            $t->string('motivo', 160)->nullable();
            $t->dateTime('atendida_en')->nullable();
            $this->comunes($t, 'trp_llegadas_origen_unico');            // registrada | duplicada
            $t->index(['dia', 'proveedor_id']);
        });
        Schema::create('trp_facturas', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 40)->nullable();
            $t->foreignId('proveedor_id')->nullable()->constrained('trp_proveedores');
            $t->string('tipo_doc', 15)->default('factura');             // factura | nota_credito
            $t->date('fecha')->nullable();
            $t->date('vence')->nullable();
            $t->decimal('total', 14, 2)->default(0);
            $t->decimal('suma_lineas', 14, 2)->default(0);              // si no coincide con el total, queda "a revisar"
            $t->unsignedSmallInteger('lineas_con_dudas')->default(0);
            $t->string('motivo_anulacion', 255)->nullable();
            $t->foreignId('duplicada_de_id')->nullable()->constrained('trp_facturas');
            $t->foreignId('reemplaza_a_id')->nullable()->constrained('trp_facturas');
            $this->comunes($t, 'trp_facturas_origen_unico');            // a_revisar | sin_dudas | confirmada | anulada
            $t->index(['proveedor_id', 'fecha']);
        });
        Schema::create('trp_factura_lineas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('factura_id')->constrained('trp_facturas');
            $t->unsignedSmallInteger('n');
            $t->string('tipo', 20);                                     // BUP, LOOSE, DO, COT_FIJO, COT_EXTRA, COT_DESCUENTO, COT_CAMION, OTRO
            $t->string('descripcion', 255)->nullable();
            $t->decimal('cantidad', 14, 4)->nullable();
            $t->decimal('tarifa', 14, 4)->nullable();
            $t->decimal('monto', 14, 2)->default(0);
            $t->date('fecha')->nullable();
            $t->unsignedInteger('unidades')->nullable();
            $this->comunes($t, 'trp_factura_lineas_origen_unico');      // vigente | anulada
        });
        foreach (['trp_proveedores' => 'trp_proveedor', 'trp_proveedor_alias' => 'trp_alias', 'trp_tarifas' => 'trp_tarifa', 'trp_tarifa_reglas' => 'trp_tarifa_regla', 'trp_cola_choferes' => 'trp_cola',
            'trp_llegadas' => 'trp_llegada', 'trp_facturas' => 'trp_factura', 'trp_factura_lineas' => 'trp_factura_linea'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita las tablas (solo desarrollo). */
    public function down(): void
    {
        foreach (['trp_factura_lineas', 'trp_facturas', 'trp_llegadas', 'trp_cola_choferes', 'trp_tarifa_reglas', 'trp_tarifas', 'trp_proveedor_alias', 'trp_proveedores'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
