<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DEVOLUCION DE ULD a la aerolinea (o a quien las presta): cada vez que se devuelven ULD vacias se deja un comprobante firmado.
 * En la referencia habia dos colecciones paralelas (comprobante firmado con OCR y "documento de devolucion" impreso); aqui es una
 * sola entidad con sus ULD en una tabla propia. El archivo del comprobante vive en Storage (no se copia aun): se guarda su nombre.
 * Una devolucion anulada se marca (con motivo), nunca se borra.
 */
return new class extends Migration
{
    /** Crea devoluciones y sus ULD con unicidad y protecciones. */
    public function up(): void
    {
        Schema::create('aereo_uld_devoluciones', function (Blueprint $t) {
            $t->id();
            $t->timestamp('devuelta_en');
            $t->string('recibido_por', 120)->nullable();                 // quien recibio las ULD (empresa/persona)
            $t->string('destino', 160)->nullable();                      // aerolinea o direccion de devolucion
            $t->string('clientes', 255)->nullable();                     // clientes cuyas ULD se devuelven (texto libre)
            $t->unsignedInteger('total_declarado')->nullable();          // cantidad que dice el comprobante
            $t->string('comprobante_nombre', 160)->nullable();
            $t->string('notas', 500)->nullable();
            $t->string('fuente', 20)->default('manual');                 // manual | comprobante | documento (de donde vino)
            $t->foreignId('estado_id')->constrained('estados');          // vigente | anulada
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 50)->nullable()->unique('uq_uld_dev_origen');
        });

        Schema::create('aereo_uld_devolucion_ulds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('devolucion_id')->constrained('aereo_uld_devoluciones');
            $t->string('uld_numero', 30);
            $t->foreignId('uld_id')->nullable()->constrained('aereo_ulds');
            $t->foreignId('estado_id')->constrained('estados');
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 70)->nullable()->unique('uq_uld_dev_ulds_origen');
            $t->unique(['devolucion_id', 'uld_numero'], 'uq_uld_dev_uld');
        });

        foreach (['aereo_uld_devoluciones' => 'uld_devolucion', 'aereo_uld_devolucion_ulds' => 'uld_devolucion_uld'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita las tablas (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('aereo_uld_devolucion_ulds');
        Schema::dropIfExists('aereo_uld_devoluciones');
    }
};
