<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ALMACEN Y SERVICIOS DE BODEGA: TARIFARIO Y LIQUIDACION. Dos circuitos distintos en la referencia, replicados por separado:
 *  - Almacen (por contenedor/WR): tarifario con eventos recepcion/despacho/opcional/manual, precios por cliente, cargos por recibo o despacho
 *    y las liquidaciones por despacho (en la referencia, "facturas MCL-nnnnnnn").
 *  - Servicios de bodega (ordenes SO): tarifario con minimos, precios por cliente, cargos por orden y liquidaciones (WS-INV-nnnn) con cobro.
 * La factura legal queda para la conexion con una entidad fiscal; aca queda lo que se cobra y a quien. Nada se borra: todo con estado.
 */
return new class extends Migration
{
    /** Columnas comunes de estado, autoria y clave de origen. */
    private function comunes(Blueprint $t, string $unicoOrigen): void
    {
        $t->foreignId('estado_id')->constrained('estados');
        $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
        $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
        $t->timestamps();
        $t->string('origen_id', 60)->nullable()->unique($unicoOrigen);
    }

    /** Crea las tablas de almacen y luego las de servicios de bodega. */
    public function up(): void
    {
        $this->almacen();
        $this->bodega();
        $mapa = ['alm_tarifas' => 'alm_tarifa', 'alm_tarifas_cliente' => 'alm_tarifa_cliente', 'alm_config_facturacion' => 'alm_config_facturacion', 'alm_liquidaciones' => 'alm_liquidacion',
            'alm_cargos' => 'alm_cargo', 'alm_servicio_tarifas' => 'alm_srv_tarifa', 'alm_servicio_tarifas_cliente' => 'alm_srv_tarifa_cliente', 'alm_servicio_liquidaciones' => 'alm_srv_liquidacion',
            'alm_servicio_liquidacion_lineas' => 'alm_srv_liq_linea', 'alm_servicio_cargos' => 'alm_srv_cargo'];
        foreach ($mapa as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Tarifario, precios por cliente, configuracion, liquidaciones y cargos de almacen. */
    private function almacen(): void
    {
        Schema::create('alm_tarifas', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 80);
            $t->string('evento', 12);                                   // recepcion | despacho | opcional | manual
            $t->string('unidad', 20);                                   // per_cbm, per_pallet, per_container, per_day_pallet, per_wr, per_bl, flat, per_label
            $t->decimal('precio', 12, 4)->default(0);
            $t->char('moneda', 3)->default('USD');
            $t->string('cargo_tipo', 5)->nullable();                    // LOC | BOND | BOTH (a que modo de carga aplica)
            $t->string('contenedor_tamano', 4)->nullable();             // 20 | 40
            $t->string('loading_tipo', 12)->nullable();                 // forklift | by_hand
            $t->string('observaciones', 160)->nullable();
            $t->unsignedSmallInteger('orden')->default(0);
            $this->comunes($t, 'uq_alm_tarifas_origen');                // activa | inactiva
        });
        Schema::create('alm_tarifas_cliente', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->foreignId('tarifa_id')->nullable()->constrained('alm_tarifas');   // nula si es un concepto propio del cliente
            $t->string('nombre', 80);
            $t->string('evento', 12);
            $t->string('unidad', 20);
            $t->decimal('precio', 12, 4)->default(0);
            $t->string('cargo_tipo', 5)->nullable();
            $t->string('observaciones', 160)->nullable();
            $t->boolean('personalizada')->default(false);
            $this->comunes($t, 'uq_alm_tarifas_cli_origen');            // activa | inactiva
            $t->index(['cliente_id', 'tarifa_id']);
        });
        Schema::create('alm_config_facturacion', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cliente_id')->nullable()->constrained('clientes');     // sin cliente = configuracion general
            $t->string('inout_logic', 10)->default('cbm_only');         // cbm_only | max (como se cobra el ingreso/egreso)
            $t->unsignedSmallInteger('free_dias_loc')->nullable();      // dias libres de almacenaje local
            $t->unsignedSmallInteger('free_dias_bond')->nullable();     // dias libres bajo aduana
            $this->comunes($t, 'uq_alm_config_fact_origen');            // activa | inactiva
        });
        Schema::create('alm_liquidaciones', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 20)->unique();                         // MCL-0000073
            $t->foreignId('despacho_id')->nullable()->constrained('alm_despachos');
            $t->foreignId('cliente_id')->nullable()->constrained('clientes');
            $t->string('booking_numero', 40)->nullable();
            $t->string('contenedor_numero', 30)->nullable();
            $t->string('referencia', 160)->nullable();
            $t->string('origen_tipo', 12)->default('despacho');         // despacho | manual
            $t->decimal('subtotal', 14, 4)->default(0);
            $t->decimal('ajuste_monto', 14, 4)->default(0);
            $t->decimal('descuento_monto', 14, 4)->default(0);
            $t->decimal('impuesto', 14, 4)->default(0);
            $t->decimal('total', 14, 4)->default(0);
            $t->char('moneda', 3)->default('USD');
            $t->unsignedSmallInteger('plazo_dias')->nullable();
            $t->date('emitida_el')->nullable();
            $t->date('vence_el')->nullable();
            $t->string('motivo_anulacion', 255)->nullable();
            $this->comunes($t, 'uq_alm_liquidaciones_origen');          // borrador | emitida | anulada
        });
        Schema::create('alm_cargos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->foreignId('recibo_id')->nullable()->constrained('alm_recibos');
            $t->foreignId('despacho_id')->nullable()->constrained('alm_despachos');
            $t->foreignId('liquidacion_id')->nullable()->constrained('alm_liquidaciones');
            $t->foreignId('tarifa_id')->nullable()->constrained('alm_tarifas');
            $t->foreignId('tarifa_cliente_id')->nullable()->constrained('alm_tarifas_cliente');
            $t->string('evento', 12);
            $t->string('nombre', 160);
            $t->string('unidad', 20);
            $t->decimal('cantidad', 14, 4)->default(1);
            $t->decimal('precio', 14, 4)->default(0);
            $t->decimal('total', 14, 4)->default(0);                    // cantidad x precio, 4 decimales (la referencia no redondea a centavos)
            $t->char('moneda', 3)->default('USD');
            $t->string('cargo_tipo', 5)->nullable();
            $t->boolean('manual')->default(false);
            $t->string('descripcion', 255)->nullable();
            $t->string('motivo_anulacion', 255)->nullable();
            $this->comunes($t, 'uq_alm_cargos_origen');                 // pendiente | liquidado | anulado
            $t->index(['cliente_id', 'estado_id']);
            $t->index('recibo_id');
            $t->index('despacho_id');
        });
    }

    /** Tarifario con minimos, precios por cliente, liquidaciones con cobro y cargos de las ordenes de servicio. */
    private function bodega(): void
    {
        Schema::create('alm_servicio_tarifas', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 80);
            $t->string('evento', 12)->nullable();
            $t->string('servicio_tipo', 30);                            // in_out, storage, transport, screening_k9, screening_xray...
            $t->string('modo_carga', 5)->default('ALL');                // ALL | LOC | BOND
            $t->string('unidad', 20);
            $t->decimal('precio', 12, 4)->default(0);
            $t->char('moneda', 3)->default('USD');
            $t->decimal('minimo_cargo', 12, 2)->nullable();             // se aplica: monto = max(cantidad x precio, minimo)
            $t->unsignedSmallInteger('free_dias')->nullable();          // almacenaje: dias libres
            $t->decimal('overage_precio', 12, 4)->nullable();           // almacenaje: precio por dia excedido (sin confirmar como se aplica)
            $t->unsignedSmallInteger('cycle_dias')->nullable();         // almacenaje: ciclo de cobro (sin confirmar)
            $t->decimal('recargo_parada_extra', 12, 2)->nullable();     // transporte: recargo por parada extra (sin confirmar)
            $t->string('observaciones', 160)->nullable();
            $t->unsignedSmallInteger('orden')->default(0);
            $this->comunes($t, 'uq_alm_srv_tarifas_origen');            // activa | inactiva
        });
        Schema::create('alm_servicio_tarifas_cliente', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->foreignId('tarifa_id')->constrained('alm_servicio_tarifas');
            $t->decimal('precio', 12, 4)->default(0);
            $t->decimal('minimo_cargo', 12, 2)->nullable();
            $this->comunes($t, 'uq_alm_srv_tarifas_cli_origen');        // activa | inactiva
            $t->index(['cliente_id', 'tarifa_id']);
        });
        Schema::create('alm_servicio_liquidaciones', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 20)->unique();                         // WS-INV-0060
            $t->foreignId('orden_id')->nullable()->constrained('alm_servicio_ordenes');
            $t->foreignId('cliente_id')->nullable()->constrained('clientes');
            $t->string('referencia', 160)->nullable();
            $t->string('awb_numero', 40)->nullable();
            $t->string('po_numero', 80)->nullable();
            $t->decimal('subtotal', 14, 4)->default(0);
            $t->decimal('descuento', 14, 4)->default(0);
            $t->decimal('total', 14, 4)->default(0);
            $t->char('moneda', 3)->default('USD');
            $t->string('plazo_etiqueta', 10)->nullable();               // N1 | N5 | N7 | N15 | N30
            $t->unsignedSmallInteger('plazo_dias')->nullable();
            $t->date('emitida_el')->nullable();
            $t->date('vence_el')->nullable();
            $t->date('pagada_el')->nullable();                          // el cobro de bodega SI existe en la referencia
            $t->string('motivo_anulacion', 255)->nullable();
            $this->comunes($t, 'uq_alm_srv_liq_origen');                // borrador | emitida | pagada | anulada
        });
        Schema::create('alm_servicio_liquidacion_lineas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('liquidacion_id')->constrained('alm_servicio_liquidaciones');
            $t->string('servicio_tipo', 30)->nullable();
            $t->string('descripcion', 255)->nullable();
            $t->decimal('cantidad', 14, 4)->nullable();
            $t->string('unidad', 20)->nullable();
            $t->decimal('precio', 14, 4)->nullable();
            $t->decimal('monto', 14, 4)->default(0);
            $t->unsignedSmallInteger('almacenaje_dias')->nullable();
            $this->comunes($t, 'uq_alm_srv_liq_lin_origen');            // vigente | anulada
        });
        Schema::create('alm_servicio_cargos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('orden_id')->nullable()->constrained('alm_servicio_ordenes');
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->foreignId('tarifa_id')->nullable()->constrained('alm_servicio_tarifas');
            $t->foreignId('liquidacion_id')->nullable()->constrained('alm_servicio_liquidaciones');
            $t->string('servicio_tipo', 30);
            $t->string('descripcion', 255)->nullable();
            $t->string('detalle', 160)->nullable();                     // "200 kg x $0.04 (min $120)"
            $t->string('unidad', 20)->nullable();
            $t->decimal('cantidad', 14, 4)->default(1);
            $t->decimal('precio', 14, 4)->default(0);
            $t->decimal('monto', 14, 4)->default(0);
            $t->char('moneda', 3)->default('USD');
            $t->boolean('manual')->default(false);
            $t->string('awb_numero', 40)->nullable();
            $t->string('po_numero', 80)->nullable();
            $t->unsignedSmallInteger('almacenaje_dias')->nullable();
            $t->string('motivo_anulacion', 255)->nullable();
            $this->comunes($t, 'uq_alm_srv_cargos_origen');             // pendiente | liquidado | pagado | anulado
            $t->index(['orden_id', 'estado_id']);
        });
    }

    /** Quita las tablas (solo en desarrollo). */
    public function down(): void
    {
        foreach (['alm_servicio_cargos', 'alm_servicio_liquidacion_lineas', 'alm_servicio_liquidaciones', 'alm_servicio_tarifas_cliente', 'alm_servicio_tarifas',
            'alm_cargos', 'alm_liquidaciones', 'alm_config_facturacion', 'alm_tarifas_cliente', 'alm_tarifas'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
