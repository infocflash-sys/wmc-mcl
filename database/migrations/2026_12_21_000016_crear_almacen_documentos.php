<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ALMACEN: CHECKLIST DOCUMENTAL. Por cada recibo/PO de un cliente se controla que esten los documentos de la carga (factura, packing,
 * 7512, certificado de origen...). Cada documento requerido es una fila con estado pendiente | presente | no aplica; ademas se adjuntan
 * archivos y comentarios, y queda un historial. Los documentos archivados o fusionados se conservan en la misma tabla (estado archivado).
 * Nada se borra: archivos y comentarios "quitados" pasan a estado quitado con motivo.
 */
return new class extends Migration
{
    /** Crea tipos, checklists, controles, archivos, comentarios e historial. */
    public function up(): void
    {
        Schema::create('alm_documento_tipos', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 20)->unique();                          // inv, pl, 7512, co, dreb, mc, sli
            $t->string('nombre', 80);
            $t->unsignedSmallInteger('orden')->default(0);
            $t->foreignId('estado_id')->constrained('estados');          // activo | inactivo
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
        });

        Schema::create('alm_documentos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cliente_id')->constrained('clientes');
            $t->foreignId('recibo_id')->nullable()->constrained('alm_recibos');   // el WR, si se pudo enlazar por numero
            $t->string('wr_numero', 30)->nullable();
            $t->string('po_numero', 80)->nullable();
            $t->string('proveedor', 160)->nullable();
            $t->string('pais', 40)->nullable();
            $t->string('tipo_carga', 4)->nullable();
            $t->string('tarifario', 60)->nullable();
            $t->boolean('tarifario_bloqueado')->default(false);
            $t->string('br', 60)->nullable();                            // numero de booking request del cliente
            $t->boolean('br_bloqueado')->default(false);
            $t->unsignedInteger('total_piezas')->nullable();
            $t->decimal('total_cbm', 12, 4)->nullable();
            $t->decimal('total_peso_kg', 12, 3)->nullable();
            $t->string('ultimo_modificado_por', 120)->nullable();
            $t->timestamp('ultimo_modificado_en')->nullable();
            $t->timestamp('archivado_en')->nullable();
            $t->string('motivo_archivo', 255)->nullable();
            $t->foreignId('fusionado_en_id')->nullable()->constrained('alm_documentos');
            $t->foreignId('estado_id')->constrained('estados');          // activo | archivado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_alm_documentos_origen');
            $t->index(['cliente_id', 'estado_id']);
            $t->index('wr_numero');
        });

        Schema::create('alm_documento_controles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('documento_id')->constrained('alm_documentos');
            $t->foreignId('tipo_id')->constrained('alm_documento_tipos');
            $t->foreignId('estado_id')->constrained('estados');          // pendiente | presente | no_aplica
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->unique(['documento_id', 'tipo_id'], 'uq_alm_control_doc_tipo');
        });

        Schema::create('alm_documento_archivos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('documento_id')->constrained('alm_documentos');
            $t->string('nombre', 200);
            $t->string('ruta', 400)->nullable();                         // ruta en el almacenamiento (los de MCL conservan su ruta original)
            $t->string('subido_por', 120)->nullable();
            $t->timestamp('subido_en')->nullable();
            $t->string('motivo_quitado', 255)->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // activo | quitado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('uq_alm_doc_archivos_origen');
        });

        Schema::create('alm_documento_comentarios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('documento_id')->constrained('alm_documentos');
            $t->string('texto', 1000);
            $t->string('autor', 120)->nullable();
            $t->timestamp('comentado_en')->nullable();
            $t->string('motivo_quitado', 255)->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // activo | quitado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('uq_alm_doc_coment_origen');
        });

        Schema::create('alm_documento_historial', function (Blueprint $t) {
            $t->id();
            $t->foreignId('documento_id')->nullable()->constrained('alm_documentos');
            $t->string('wr_numero', 30)->nullable();
            $t->string('po_numero', 80)->nullable();
            $t->string('accion', 40);                                    // check_toggle, comment_add, file_delete...
            $t->text('detalle')->nullable();                             // como lo registro MCL (JSON o texto)
            $t->string('usuario', 120)->nullable();
            $t->timestamp('ocurrio_en')->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // registrado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_alm_doc_hist_origen');
            $t->index(['documento_id', 'ocurrio_en']);
        });

        foreach (['alm_documento_tipos' => 'alm_documento_tipo', 'alm_documentos' => 'alm_documento', 'alm_documento_controles' => 'alm_documento_control', 'alm_documento_archivos' => 'alm_documento_archivo',
            'alm_documento_comentarios' => 'alm_documento_comentario', 'alm_documento_historial' => 'alm_documento_historial'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita las tablas (solo para deshacer en desarrollo). */
    public function down(): void
    {
        foreach (['historial', 'comentarios', 'archivos', 'controles'] as $s) {
            Schema::dropIfExists('alm_documento_' . $s);
        }
        Schema::dropIfExists('alm_documentos');
        Schema::dropIfExists('alm_documento_tipos');
    }
};
