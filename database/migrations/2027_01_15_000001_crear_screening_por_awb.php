<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SCREENING POR AWB: un booking puede traer varias guias (AWB) y la produccion de MCL (desde el 18/12/2026) lleva el avance
 * del screening POR CADA AWB (estado, piezas declaradas y verificadas, certificados que suman). El screening del booking pasa a
 * ser el resumen de sus AWB. Cada certificado (una ULD o piezas sueltas de un AWB) queda en su propia fila; si un certificado
 * nuevo lo reemplaza, el viejo queda "reemplazado" (nunca se borra) y deja de sumar.
 */
return new class extends Migration
{
    /** Crea el avance por AWB y sus certificados, con unicidad y protecciones. */
    public function up(): void
    {
        Schema::create('aereo_screening_awbs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('screening_id')->constrained('aereo_screenings');
            $t->foreignId('guia_id')->nullable()->constrained('aereo_guias');          // guia del booking con ese AWB (si se encontro)
            $t->char('awb', 11);                                                       // AWB normalizado (11 digitos)
            $t->unsignedInteger('piezas_declaradas')->default(0);
            $t->unsignedInteger('piezas_verificadas')->default(0);                     // suma de los certificados vigentes
            $t->boolean('excede')->default(false);                                     // MCL marcaba "over": aqui nunca se supera, queda en revision
            $t->foreignId('estado_id')->constrained('estados');                        // pendiente | parcial | completo
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 130)->nullable()->unique('uq_scr_awb_origen');
            $t->unique(['screening_id', 'awb'], 'uq_scr_awb_screening');
        });

        Schema::create('aereo_screening_certificados', function (Blueprint $t) {
            $t->id();
            $t->foreignId('screening_awb_id')->constrained('aereo_screening_awbs');
            $t->string('uld', 40)->nullable();
            $t->boolean('suelta')->default(false);                                     // piezas sueltas (sin ULD)
            $t->timestamp('revisado_en')->nullable();
            $t->unsignedInteger('piezas')->default(0);
            $t->boolean('manual')->default(false);                                     // cargado a mano y no desde el certificado
            $t->string('nota', 255)->nullable();
            $t->foreignId('reemplazado_por_id')->nullable()->constrained('aereo_screening_certificados');
            $t->foreignId('estado_id')->constrained('estados');                        // vigente | reemplazado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 130)->nullable()->unique('uq_scr_cert_origen');
        });

        foreach (['aereo_screening_awbs' => 'screening_awb', 'aereo_screening_certificados' => 'screening_certificado'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita las tablas (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('aereo_screening_certificados');
        Schema::dropIfExists('aereo_screening_awbs');
    }
};
