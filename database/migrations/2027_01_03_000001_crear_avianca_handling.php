<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AVIANCA / TAMPA CARGO: handling a la aerolinea. Cada vuelo (M4093...) trae guias (AWB) armadas en pallets; el peso de cada guia se
 * toma de las etiquetas de pallet (pallet tags) y se liquida por quincena a una tarifa por kg (hoy USD 0,205 plana).
 * Tablas `avi_` (las `av_*` son el volcado de la referencia y no se tocan). Cada tabla lleva estado: nada se borra.
 *  - avi_vuelos / avi_guias / avi_pallet_tags(+lineas): la operacion.
 *  - avi_tarifas(+escalones): tarifario con vigencia (los escalones se guardan pero NO se aplican: la referencia solo uso modo plano).
 *  - avi_liquidaciones(+vuelos, lineas, cargos): la liquidacion previa del periodo (borrador -> revisada -> emitida; anulada con motivo).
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

    /** Crea las tablas de operacion, tarifario y liquidacion. */
    public function up(): void
    {
        Schema::create('avi_vuelos', function (Blueprint $t) {
            $t->id();
            $t->string('numero_vuelo', 20);
            $t->dateTime('salida_en')->nullable();                      // etd, hora local de origen
            $t->string('origen', 5)->default('MIA');
            $t->string('destino', 5)->nullable();
            $t->boolean('mercancia_peligrosa')->default(false);
            $t->boolean('baterias_litio')->default(false);
            $t->foreignId('aereo_vuelo_id')->nullable()->constrained('aereo_vuelos');   // vuelo del circuito aereo comun, si nacio alli
            $t->string('motivo_cancelacion', 255)->nullable();
            $this->comunes($t, 'uq_avi_vuelos_origen');                 // abierto | despachado | cancelado
            $t->index(['salida_en', 'estado_id']);
        });

        Schema::create('avi_guias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vuelo_id')->constrained('avi_vuelos');
            $t->string('awb_numero', 20);
            $t->unsignedInteger('piezas')->nullable();
            $t->decimal('peso_bruto_kg', 12, 3)->nullable();
            $t->decimal('peso_cobrable_kg', 12, 3)->nullable();
            $t->string('agente', 120)->nullable();
            $t->string('consignatario', 120)->nullable();
            $t->string('embarcador', 120)->nullable();
            $t->boolean('mercancia_peligrosa')->default(false);
            $t->boolean('baterias_litio')->default(false);
            $t->boolean('facturable')->default(true);                   // la referencia marca algunas guias como no facturables
            $t->decimal('kg_facturable_manual', 12, 3)->nullable();     // excepcion de peso de almacen (whr_override)
            $t->foreignId('movida_desde_vuelo_id')->nullable()->constrained('avi_vuelos');
            $t->string('motivo_retiro', 255)->nullable();
            $this->comunes($t, 'uq_avi_guias_origen');                  // activa | retirada
            $t->index(['vuelo_id', 'awb_numero']);
            $t->index('awb_numero');
        });

        Schema::create('avi_pallet_tags', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vuelo_id')->constrained('avi_vuelos');
            $t->string('pallet_numero', 30)->nullable();
            $t->string('destino', 5)->nullable();
            $t->date('fecha')->nullable();
            $t->unsignedInteger('piezas_total')->default(0);
            $t->decimal('peso_total_kg', 12, 3)->default(0);
            $t->foreignId('duplicado_de_id')->nullable()->constrained('avi_pallet_tags');
            $t->string('nota', 255)->nullable();
            $this->comunes($t, 'uq_avi_pallet_tags_origen');            // activo | duplicado (no suma peso)
            $t->index(['vuelo_id', 'estado_id']);
        });

        Schema::create('avi_pallet_tag_lineas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pallet_tag_id')->constrained('avi_pallet_tags');
            $t->string('awb_numero', 20);
            $t->unsignedInteger('piezas')->default(0);
            $t->decimal('peso_kg', 12, 3)->default(0);
            $t->string('observacion', 160)->nullable();
            $this->comunes($t, 'uq_avi_pallet_lineas_origen');          // vigente | corregida
            $t->index('awb_numero');
        });

        Schema::create('avi_tarifas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cliente_id')->constrained('clientes');       // quien paga el handling (Tampa Cargo SAS)
            $t->string('modo', 12)->default('plana');                   // plana | escalonada (esta ultima sin confirmar: no se aplica)
            $t->decimal('tarifa_kg', 10, 4);
            $t->char('moneda', 3)->default('USD');
            $t->unsignedSmallInteger('plazo_dias')->default(15);
            $t->string('plazo_etiqueta', 10)->nullable();               // N15
            $t->string('direccion_facturacion', 200)->nullable();
            $t->string('identificacion_fiscal', 30)->nullable();
            $t->date('vigente_desde')->nullable();
            $t->date('vigente_hasta')->nullable();
            $this->comunes($t, 'uq_avi_tarifas_origen');                // vigente | reemplazada
        });

        Schema::create('avi_tarifa_escalones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tarifa_id')->constrained('avi_tarifas');
            $t->unsignedBigInteger('desde_kg');
            $t->unsignedBigInteger('hasta_kg');
            $t->decimal('tarifa_kg', 10, 4);
            $this->comunes($t, 'uq_avi_escalones_origen');              // vigente | reemplazado
        });

        Schema::create('avi_liquidaciones', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 20)->unique();                         // AV-INV-00001
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->foreignId('tarifa_id')->nullable()->constrained('avi_tarifas');
            $t->string('origen_tipo', 12)->default('calculada');        // calculada | externa (factura real cargada) | excel (detalle de Tampa)
            $t->string('periodo_etiqueta', 40)->nullable();             // 2026-07-Q1 / November 16-30, 2026
            $t->date('periodo_inicio')->nullable();
            $t->date('periodo_fin')->nullable();
            $t->date('emitida_el')->nullable();
            $t->date('vence_el')->nullable();
            $t->string('referencia', 255)->nullable();
            $t->string('modo', 12)->default('plana');
            $t->decimal('tarifa_kg', 10, 4)->nullable();
            $t->decimal('kg_total', 14, 3)->default(0);
            $t->decimal('subtotal', 14, 2)->default(0);
            $t->decimal('ajuste', 14, 2)->default(0);
            $t->string('ajuste_nota', 255)->nullable();
            $t->decimal('total', 14, 2)->default(0);
            $t->char('moneda', 3)->default('USD');
            $t->string('archivo_detalle', 160)->nullable();            // Excel de origen (solo el nombre)
            $t->string('motivo_anulacion', 255)->nullable();
            $this->comunes($t, 'uq_avi_liquidaciones_origen');          // borrador | revisada | emitida | anulada
            $t->index(['periodo_inicio', 'periodo_fin']);
        });

        Schema::create('avi_liquidacion_vuelos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('liquidacion_id')->constrained('avi_liquidaciones');
            $t->foreignId('vuelo_id')->nullable()->constrained('avi_vuelos');
            $t->string('numero_vuelo', 20);
            $t->date('fecha')->nullable();
            $t->decimal('kg_total', 14, 3)->default(0);
            $this->comunes($t, 'uq_avi_liq_vuelos_origen');             // incluido | excluido
        });

        Schema::create('avi_liquidacion_lineas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('liquidacion_id')->constrained('avi_liquidaciones');
            $t->string('numero_vuelo', 20)->nullable();
            $t->string('awb_numero', 20);
            $t->date('fecha')->nullable();
            $t->decimal('kg_bruto', 12, 3)->default(0);
            $t->decimal('kg_facturable', 12, 3)->default(0);            // peso de almacen: pallet tags, o el bruto si no hay
            $t->unsignedInteger('piezas')->nullable();
            $t->decimal('tarifa_kg', 10, 4)->nullable();
            $t->decimal('total', 14, 2)->default(0);
            $this->comunes($t, 'uq_avi_liq_lineas_origen');             // vigente | excluida (con la liquidacion en borrador)
            $t->index(['liquidacion_id', 'awb_numero']);
        });

        Schema::create('avi_liquidacion_cargos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('liquidacion_id')->constrained('avi_liquidaciones');
            $t->string('descripcion', 200);
            $t->decimal('cantidad', 12, 3)->default(1);
            $t->decimal('tarifa', 10, 4)->default(0);
            $t->decimal('total', 14, 2)->default(0);
            $this->comunes($t, 'uq_avi_liq_cargos_origen');             // vigente | anulado
        });

        $tablas = ['avi_vuelos' => 'avi_vuelo', 'avi_guias' => 'avi_guia', 'avi_pallet_tags' => 'avi_pallet_tag', 'avi_pallet_tag_lineas' => 'avi_pallet_linea',
            'avi_tarifas' => 'avi_tarifa', 'avi_tarifa_escalones' => 'avi_escalon', 'avi_liquidaciones' => 'avi_liquidacion', 'avi_liquidacion_vuelos' => 'avi_liq_vuelo',
            'avi_liquidacion_lineas' => 'avi_liq_linea', 'avi_liquidacion_cargos' => 'avi_liq_cargo'];
        foreach ($tablas as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita las tablas (solo en desarrollo). */
    public function down(): void
    {
        foreach (['avi_liquidacion_cargos', 'avi_liquidacion_lineas', 'avi_liquidacion_vuelos', 'avi_liquidaciones', 'avi_tarifa_escalones', 'avi_tarifas',
            'avi_pallet_tag_lineas', 'avi_pallet_tags', 'avi_guias', 'avi_vuelos'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
