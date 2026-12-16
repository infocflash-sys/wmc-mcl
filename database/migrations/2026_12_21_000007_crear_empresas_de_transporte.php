<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EMPRESAS DE TRANSPORTE: maestro de las empresas que traen o retiran carga (GEO & P, COT, NAS, WFS...). En la referencia la
 * empresa se escribe a mano en cada recepcion (2.465 de 2.675, 94 variantes del mismo nombre: "GEO&P", "GEO & P"). Aqui hay una
 * sola fila por empresa (`nombre_normalizado` evita duplicados) y la recepcion y la orden de retiro la referencian.
 * Se modela SOLO la empresa; el chofer, su documento y su patente quedan fuera por la regla de datos personales.
 */
return new class extends Migration
{
    /** Crea el maestro y enlaza recepciones y retiros. */
    public function up(): void
    {
        Schema::create('empresas_transporte', function (Blueprint $t) {
            $t->id();
            $t->string('nombre', 120);
            $t->string('nombre_normalizado', 120)->unique();             // mayusculas sin simbolos ni espacios: "GEO&P" y "GEO & P" son la misma
            $t->foreignId('estado_id')->constrained('estados');          // activo | inactivo
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
        });
        ProteccionSinBorrado::aplicar('empresas_transporte');
        ProteccionTransiciones::aplicar('empresas_transporte', 'empresa_transporte');

        foreach (['aereo_recepciones', 'aereo_retiros'] as $tabla) {
            Schema::table($tabla, function (Blueprint $t) {
                $t->foreignId('empresa_transporte_id')->nullable()->constrained('empresas_transporte');
            });
        }
    }

    /** Quita las columnas y el maestro (solo para deshacer en desarrollo). */
    public function down(): void
    {
        foreach (['aereo_recepciones', 'aereo_retiros'] as $tabla) {
            Schema::table($tabla, function (Blueprint $t) use ($tabla) {
                $t->dropConstrainedForeignId('empresa_transporte_id');
            });
        }
        Schema::dropIfExists('empresas_transporte');
    }
};
