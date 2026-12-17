<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ALMACEN: SERVICIOS DE BODEGA. Un cliente pide servicios sobre una carga (ingreso y egreso, screening, inspeccion, almacenaje,
 * transporte, armado/desarmado de ULD...). Cada pedido es una ORDEN DE SERVICIO (SO) con sus servicios (items), las guias que
 * trae (AWB), las inspecciones realizadas, los documentos adjuntos y las ordenes de ENTREGA (DO) al transportista.
 * NO se replican: datos del chofer ni del receptor (nombre, licencia, PIN, patente, firma/ID), fotos, posiciones GPS ni los
 * correos de las personas. La facturacion de estos servicios va con la facturacion global (cargos y facturas de bodega).
 * Tablas `alm_` (las `bodega_*` son el volcado de la referencia).
 */
return new class extends Migration
{
    /** Crea las seis tablas con sus protecciones. */
    public function up(): void
    {
        Schema::create('alm_servicio_ordenes', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 30)->unique();                          // SO-AAMMDD-NNNN
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->string('awb_numero', 40)->nullable();
            $t->string('referencia', 60)->nullable();
            $t->unsignedInteger('piezas_declaradas')->nullable();
            $t->decimal('peso_declarado_kg', 12, 3)->nullable();
            $t->string('descripcion_carga', 160)->nullable();
            $t->string('tipo_carga', 10)->default('GENERAL');            // GENERAL | DG | SPECIAL | OTHER
            $t->string('modo_carga', 4)->default('LOC');                 // LOC | BOND
            $t->string('notas', 255)->nullable();
            $t->foreignId('recibo_id')->nullable()->constrained('alm_recibos');   // el WR si la carga se quedo en bodega
            $t->boolean('solo_transporte')->default(false);
            $t->boolean('solo_tarifa')->default(false);
            $t->string('transporte_tipo', 20)->nullable();               // loose | bup
            $t->unsignedInteger('bup_cantidad')->nullable();
            $t->string('retiro_desde', 120)->nullable();
            $t->string('entregar_en', 130)->nullable();
            $t->text('ulds')->nullable();
            $t->timestamp('ingresada_en')->nullable();                   // check in
            $t->timestamp('recibida_en')->nullable();
            $t->timestamp('completada_en')->nullable();
            $t->timestamp('facturada_en')->nullable();
            $t->timestamp('cerrada_en')->nullable();
            $t->timestamp('prueba_entrega_en')->nullable();              // POD: solo la fecha; sin nombre, ID ni foto del receptor
            $t->string('prueba_entrega_notas', 255)->nullable();
            $t->string('motivo_anulacion', 255)->nullable();
            $t->foreignId('estado_id')->constrained('estados');
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_alm_srv_ordenes_origen');
            $t->index(['cliente_id', 'estado_id']);
        });

        Schema::create('alm_servicio_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('orden_id')->constrained('alm_servicio_ordenes');
            $t->string('tipo', 30);                                      // in_out, transport, screening_xray, screening_k9, storage...
            $t->string('metodo', 20)->nullable();
            $t->string('cantidad', 60)->nullable();                      // texto libre como en la referencia (a veces "2 pallets")
            $t->string('ubicacion', 60)->nullable();
            $t->string('notas', 255)->nullable();
            $t->string('programado_en', 60)->nullable();
            $t->timestamp('iniciado_en')->nullable();
            $t->timestamp('completado_en')->nullable();
            $t->string('retiro_desde', 120)->nullable();
            $t->string('entregar_en', 130)->nullable();
            $t->string('orden_entrega_numero', 30)->nullable();          // DO vinculada, si es un servicio de transporte
            $t->foreignId('estado_id')->constrained('estados');          // pendiente | en_proceso | completado | anulado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('uq_alm_srv_items_origen');
        });

        Schema::create('alm_servicio_awbs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('orden_id')->constrained('alm_servicio_ordenes');
            $t->string('clase', 10);                                     // carga (lineas de la orden) | desarmado (AWB de un ULD a desarmar)
            $t->string('awb_numero', 40)->nullable();
            $t->string('referencia', 60)->nullable();
            $t->unsignedInteger('piezas')->nullable();
            $t->decimal('peso_kg', 12, 3)->nullable();
            $t->unsignedInteger('piezas_recibidas')->nullable();
            $t->decimal('peso_recibido_kg', 12, 3)->nullable();
            $t->boolean('confirmada')->default(false);
            $t->string('nota', 255)->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // activo | anulado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('uq_alm_srv_awbs_origen');
        });

        Schema::create('alm_servicio_inspecciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('orden_id')->constrained('alm_servicio_ordenes');
            $t->foreignId('item_id')->nullable()->constrained('alm_servicio_items');
            $t->string('awb_numero', 40)->nullable();
            $t->string('metodo', 20)->nullable();
            $t->unsignedInteger('piezas_inspeccionadas')->nullable();
            $t->unsignedInteger('piezas_total')->nullable();
            $t->string('resultado', 20)->nullable();
            $t->string('inspector', 80)->nullable();                     // solo el nombre; sin correo
            $t->string('ccsf_numero', 40)->nullable();
            $t->timestamp('inspeccionada_en')->nullable();
            $t->string('notas', 255)->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // registrada
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 80)->nullable()->unique('uq_alm_srv_insp_origen');
        });

        Schema::create('alm_servicio_entregas', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 30)->unique();                          // WS-DO-00026
            $t->foreignId('orden_id')->constrained('alm_servicio_ordenes');
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->foreignId('empresa_transporte_id')->nullable()->constrained('empresas_transporte');
            $t->string('awb_numero', 40)->nullable();
            $t->unsignedInteger('piezas')->nullable();
            $t->decimal('peso_kg', 12, 3)->nullable();
            $t->unsignedInteger('bup_cantidad')->nullable();
            $t->string('transporte_tipo', 20)->nullable();
            $t->string('retiro_desde', 120)->nullable();
            $t->string('entregar_en', 130)->nullable();
            $t->text('ulds')->nullable();
            $t->string('metodo_custodia', 24)->nullable();
            $t->string('sello_numero', 40)->nullable();
            $t->timestamp('aceptada_en')->nullable();                    // hitos del seguimiento (sin GPS)
            $t->timestamp('en_retiro_en')->nullable();
            $t->timestamp('cargada_en')->nullable();
            $t->timestamp('entregada_en')->nullable();
            $t->string('notas_entrega', 255)->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // activa | completa | entregada
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_alm_srv_entregas_origen');
        });

        Schema::create('alm_servicio_documentos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('orden_id')->constrained('alm_servicio_ordenes');
            $t->string('nombre_archivo', 160);
            $t->string('ruta', 200)->nullable();                         // ruta en el almacenamiento de la referencia; el archivo no se copia
            $t->timestamp('subido_en')->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // activo | quitado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('uq_alm_srv_docs_origen');
        });

        $tablas = ['alm_servicio_ordenes' => 'alm_servicio_orden', 'alm_servicio_items' => 'alm_servicio_item', 'alm_servicio_awbs' => 'alm_servicio_awb',
            'alm_servicio_inspecciones' => 'alm_servicio_inspeccion', 'alm_servicio_entregas' => 'alm_servicio_entrega', 'alm_servicio_documentos' => 'alm_servicio_documento'];
        foreach ($tablas as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita las tablas (solo en desarrollo). */
    public function down(): void
    {
        foreach (['alm_servicio_documentos', 'alm_servicio_entregas', 'alm_servicio_inspecciones', 'alm_servicio_awbs', 'alm_servicio_items', 'alm_servicio_ordenes'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
