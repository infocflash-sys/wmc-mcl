<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MOTOR DE CARGOS, REGLAS DE LA PRODUCCION DE MCL. La referencia genera, al despachar cada guia, un conjunto de lineas que depende de
 * (a) el tipo de carga de la guia (LOOSE suelta / BUP armada en ULD), (b) la configuracion del cliente y (c) la aerolinea. Para
 * replicar ese QUE sin copiar su codigo se agregan: en el concepto, a que tipo de carga aplica, como se calcula la cantidad y en que
 * linea impresa se agrupa (p. ej. BUILD UP + K9 + DROP OFF suma tres componentes); en el cliente, la base de pallets y si la madera
 * se cobra por kilo; en la guia, su tipo de carga; y en el cargo, el nombre impreso y los componentes del precio.
 */
return new class extends Migration
{
    /** Agrega las columnas (todas opcionales: lo que ya existe se comporta igual). */
    public function up(): void
    {
        Schema::table('tarifa_conceptos', function (Blueprint $t) {
            $t->string('aplica_a', 5)->nullable()->after('unidad');                 // LOOSE | BUP | null = ambos
            $t->string('regla_cantidad', 20)->nullable()->after('aplica_a');        // peso_cobrable | uno_por_guia | pallets_piezas | pallets_peso | ninguna | null = segun unidad
            $t->string('nombre_en_cargo', 100)->nullable()->after('regla_cantidad'); // como se imprime la linea
            $t->string('agrupa_en', 100)->nullable()->after('nombre_en_cargo');     // varios conceptos con el mismo valor suman en una sola linea
            $t->unsignedSmallInteger('precedencia')->default(0)->after('agrupa_en'); // en un grupo, la mayor precedencia habilitada gana sola (all-in)
        });
        Schema::table('clientes_facturacion', function (Blueprint $t) {
            $t->decimal('kg_por_pallet', 10, 2)->nullable()->after('base_peso');    // BUILD UP WOODEN PALLET: pallets = cobrable / kg_por_pallet (divisor / multiplicador de MCL)
            $t->boolean('madera_por_kg')->default(false)->after('kg_por_pallet');   // la madera (wooden pallet) se cobra por kilo y no por pallet
            $t->string('madera_aplica_a', 5)->nullable()->after('madera_por_kg');   // BUP | LOOSE | null = ambos
        });
        Schema::table('aereo_guias', function (Blueprint $t) {
            $t->string('tipo_carga', 5)->nullable()->after('awb_origen_normalizado'); // LOOSE | BUP (si falta se toma de la recepcion)
        });
        Schema::table('aereo_cargos', function (Blueprint $t) {
            $t->string('nombre_cargo', 120)->nullable()->after('concepto_id');       // nombre impreso de la linea
            $t->string('componentes', 255)->nullable()->after('nombre_cargo');       // detalle del precio compuesto, p. ej. 0.114+0.07+0.016
        });
    }

    /** Quita las columnas (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::table('aereo_cargos', fn (Blueprint $t) => $t->dropColumn(['nombre_cargo', 'componentes']));
        Schema::table('aereo_guias', fn (Blueprint $t) => $t->dropColumn('tipo_carga'));
        Schema::table('clientes_facturacion', fn (Blueprint $t) => $t->dropColumn(['kg_por_pallet', 'madera_por_kg', 'madera_aplica_a']));
        Schema::table('tarifa_conceptos', fn (Blueprint $t) => $t->dropColumn(['aplica_a', 'regla_cantidad', 'nombre_en_cargo', 'agrupa_en', 'precedencia']));
    }
};
