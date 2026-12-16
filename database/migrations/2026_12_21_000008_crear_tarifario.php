<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * TARIFARIO: lo que MCL le cobra a cada cliente. En la referencia hay dos mecanismos mezclados: una "bolsa" de claves sueltas dentro
 * de la ficha del cliente (handling_loose_rate, screening_rate, excepciones por aerolinea...) y una lista general de 21 conceptos con
 * excepciones por cliente. Aqui es UN solo modelo relacional:
 *   - `tarifa_conceptos`: catalogo (que se cobra, en que unidad, precio de lista y minimo).
 *   - `tarifas_cliente`: precio de un concepto para un cliente (y opcionalmente una aerolinea) CON VIGENCIA por fechas. Cambiar un precio
 *     crea una version nueva y cierra la anterior; el historial queda. La base garantiza UNA sola tarifa vigente por cliente + concepto
 *     + aerolinea (en la referencia no habia unicidad y aparecieron pares duplicados).
 *   - `clientes_facturacion`: datos de facturacion del cliente (razon social, cuenta, condicion de pago, base de peso).
 * Nada se borra: la tarifa se reemplaza y el concepto se inactiva.
 */
return new class extends Migration
{
    /** Crea las tres tablas con sus protecciones. */
    public function up(): void
    {
        Schema::create('tarifa_conceptos', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 60)->unique();
            $t->string('nombre', 120);
            $t->string('categoria', 30)->nullable();                     // handling, screening, transporte, almacenaje, valor agregado, mercancia peligrosa
            $t->string('unidad', 24);                                    // por_kg, por_awb, por_pallet, por_uld, plano, por_hora, por_caja, por_unidad_excedida
            $t->decimal('tarifa_lista', 12, 4)->nullable();              // precio de la lista general (referencia; el cliente puede tener otro)
            $t->decimal('cargo_minimo', 12, 2)->nullable();
            $t->char('moneda', 3)->default('USD');
            $t->foreignId('estado_id')->constrained('estados');          // activo | inactivo
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
        });

        Schema::create('tarifas_cliente', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->foreignId('concepto_id')->constrained('tarifa_conceptos');
            $t->foreignId('aerolinea_id')->nullable()->constrained('aerolineas');   // null = vale para todas las aerolineas
            $t->string('aerolinea_texto', 80)->nullable();                          // nombre tal como estaba si no coincide con una aerolinea
            $t->decimal('tarifa', 12, 4);
            $t->decimal('cargo_minimo', 12, 2)->nullable();
            $t->char('moneda', 3)->default('USD');
            $t->boolean('habilitada')->default(true);                    // "enabled" de la referencia: el concepto existe pero no se cobra
            $t->date('vigente_desde');
            $t->date('vigente_hasta')->nullable();
            $t->unsignedTinyInteger('es_vigente')->nullable();           // 1 mientras es la version vigente; NULL en las reemplazadas
            $t->unsignedBigInteger('aerolinea_clave')->storedAs('IFNULL(aerolinea_id, 0)');
            $t->foreignId('estado_id')->constrained('estados');          // vigente | reemplazada
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 140)->nullable()->unique('uq_tarifas_cliente_origen');
            // UNA sola vigente por cliente + concepto + aerolinea (las reemplazadas llevan es_vigente NULL y no chocan)
            $t->unique(['cliente_id', 'concepto_id', 'aerolinea_clave', 'es_vigente'], 'uq_tarifa_vigente');
        });
        DB::statement('ALTER TABLE tarifas_cliente ADD CONSTRAINT chk_tarifa_vigencia CHECK (vigente_hasta IS NULL OR vigente_hasta >= vigente_desde)');

        Schema::create('clientes_facturacion', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cliente_id')->unique()->constrained('clientes');
            $t->string('razon_social', 160)->nullable();
            $t->string('id_fiscal', 40)->nullable();
            $t->string('numero_cuenta', 40)->nullable();
            $t->string('direccion_facturacion', 255)->nullable();
            $t->unsignedSmallInteger('condicion_pago_dias')->nullable();
            $t->string('condicion_pago_texto', 20)->nullable();          // N15, N30...
            $t->boolean('cargos_automaticos')->default(false);           // genera cargos solo al despachar
            $t->string('base_peso', 10)->default('cobrable');            // cobrable | bruto
            $t->foreignId('estado_id')->constrained('estados');          // activo | inactivo
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
        });

        foreach (['tarifa_conceptos' => 'tarifa_concepto', 'tarifas_cliente' => 'tarifa_cliente', 'clientes_facturacion' => 'cliente_facturacion'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita las tablas (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('clientes_facturacion');
        Schema::dropIfExists('tarifas_cliente');
        Schema::dropIfExists('tarifa_conceptos');
    }
};
