<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ALMACEN: RECIBO DE ALMACEN (WR). Carga que un cliente deja en la bodega (retail/contenedores, p. ej. Sodimac) hasta que sale
 * en un contenedor. Un recibo tiene lineas de embalaje (skid/caja con medidas, cbm y peso) y, si hace falta, lineas por SKU. Nada
 * se borra: un recibo equivocado se cancela (con motivo) y uno duplicado se fusiona en otro. Datos personales del chofer (nombre,
 * licencia) NO se replican. Tablas con prefijo `alm_` (las `almacen_*` son el volcado de la referencia, no se tocan).
 */
return new class extends Migration
{
    /** Crea recibos, lineas de embalaje y lineas por SKU con protecciones. */
    public function up(): void
    {
        Schema::create('alm_recibos', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 30)->unique();                         // WR-000123 / WS-000091 (unico: en la referencia habia 12 repetidos)
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->string('consignatario', 160)->nullable();
            $t->string('empresa', 160)->nullable();
            $t->string('po_numero', 80)->nullable();
            $t->string('tipo_carga', 4);                                 // LOC (local) | BOND (bajo aduana)
            $t->string('puerto_origen', 10)->nullable();
            $t->string('puerto_destino', 10)->nullable();
            $t->string('awb_numero', 20)->nullable();
            $t->string('orden_servicio_numero', 40)->nullable();         // SO-... de servicios de bodega
            $t->unsignedInteger('piezas_declaradas')->nullable();
            $t->unsignedInteger('total_cantidad')->nullable();
            $t->decimal('total_cbm', 12, 4)->nullable();
            $t->decimal('total_peso_kg', 12, 3)->nullable();
            $t->string('observaciones', 1000)->nullable();
            $t->string('contenedor_numero', 20)->nullable();             // al despacharse
            $t->timestamp('recibido_en')->nullable();
            $t->timestamp('despachado_en')->nullable();
            $t->string('motivo_cancelacion', 255)->nullable();
            $t->foreignId('fusionado_en_id')->nullable()->constrained('alm_recibos');   // si se fusiono, en cual
            $t->foreignId('estado_id')->constrained('estados');          // recibido | reservado | despachado | cancelado | fusionado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_alm_recibos_origen');
            $t->index(['cliente_id', 'estado_id']);
        });

        Schema::create('alm_recibo_lineas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recibo_id')->constrained('alm_recibos');
            $t->unsignedSmallInteger('orden')->nullable();
            $t->string('embalaje', 30)->nullable();                      // SKID, BOX, PALLET...
            $t->unsignedInteger('cantidad')->default(1);
            $t->decimal('largo_cm', 8, 2)->nullable();
            $t->decimal('ancho_cm', 8, 2)->nullable();
            $t->decimal('alto_cm', 8, 2)->nullable();
            $t->decimal('cbm', 10, 4)->nullable();
            $t->decimal('peso_kg', 10, 3)->nullable();
            $t->boolean('mercancia_peligrosa')->default(false);
            $t->boolean('baterias_litio')->default(false);
            $t->string('ubicacion', 60)->nullable();
            $t->string('observaciones', 500)->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // activa | inactiva
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_alm_lineas_origen');
        });

        Schema::create('alm_recibo_sku_lineas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recibo_id')->constrained('alm_recibos');
            $t->string('sku', 60);
            $t->string('vin', 40)->nullable();
            $t->unsignedInteger('case_pack')->nullable();
            $t->unsignedInteger('cantidad_recibida')->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // activa | inactiva
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_alm_sku_origen');
        });

        foreach (['alm_recibos' => 'alm_recibo', 'alm_recibo_lineas' => 'alm_recibo_linea', 'alm_recibo_sku_lineas' => 'alm_recibo_sku_linea'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita las tablas (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('alm_recibo_sku_lineas');
        Schema::dropIfExists('alm_recibo_lineas');
        Schema::dropIfExists('alm_recibos');
    }
};
