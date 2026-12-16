<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SERVICIO K9 (perros de screening): el plan diario que MCL le pide al proveedor (franjas de horas por dia) y las facturas que el
 * proveedor manda por ese servicio, con sus lineas, para poder auditar lo cobrado contra lo pedido. En la referencia el plan era un
 * documento por dia con una lista anidada de franjas; aqui son dos tablas (dia y franja) y la franja se quita pasando a inactiva.
 * Las facturas del proveedor quedan de solo lectura (se cargan por conciliacion; la lectura con IA y el reclamo quedan para despues).
 */
return new class extends Migration
{
    /** Crea dias, franjas, facturas y lineas con sus protecciones. */
    public function up(): void
    {
        Schema::create('aereo_k9_dias', function (Blueprint $t) {
            $t->id();
            $t->date('fecha')->unique();
            $t->string('nota', 500)->nullable();
            $t->boolean('historico')->default(false);                    // plan reconstruido a posteriori (no se pidio ese dia)
            $t->foreignId('estado_id')->constrained('estados');          // activo | inactivo
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 20)->nullable()->unique('uq_k9_dias_origen');
        });

        Schema::create('aereo_k9_bloques', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dia_id')->constrained('aereo_k9_dias');
            $t->time('hora_inicio');
            $t->time('hora_fin');
            $t->string('tarifa', 10)->nullable();                        // regular | adhoc (si es pedido fuera de plan)
            $t->string('autoriza', 120)->nullable();
            $t->string('motivo', 1000)->nullable();
            $t->string('paga', 20)->nullable();                          // quien paga el bloque (ej. av)
            $t->foreignId('estado_id')->constrained('estados');          // activo | inactivo
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_k9_bloques_origen');
        });

        Schema::create('aereo_k9_facturas', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 40)->nullable();
            $t->string('cliente', 120)->nullable();
            $t->date('fecha')->nullable();
            $t->date('periodo_desde')->nullable();
            $t->date('periodo_hasta')->nullable();
            $t->decimal('total', 14, 2)->nullable();
            $t->string('resultado_lectura', 20)->nullable();             // sin_dudas | a_revisar | duplicada | anulada (como la dejo la referencia)
            $t->string('archivo_nombre', 160)->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // vigente | anulada
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_k9_facturas_origen');
        });

        Schema::create('aereo_k9_factura_lineas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('factura_id')->constrained('aereo_k9_facturas');
            $t->unsignedSmallInteger('numero_linea');
            $t->date('fecha')->nullable();
            $t->string('tipo', 10)->nullable();                          // regular | adhoc
            $t->string('descripcion', 255)->nullable();
            $t->decimal('cantidad_horas', 8, 2)->nullable();
            $t->decimal('tarifa', 10, 2)->nullable();
            $t->decimal('monto', 14, 2)->nullable();
            $t->foreignId('estado_id')->constrained('estados');          // vigente
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 40)->nullable()->unique('uq_k9_lineas_origen');
        });

        foreach (['aereo_k9_dias' => 'k9_dia', 'aereo_k9_bloques' => 'k9_bloque', 'aereo_k9_facturas' => 'k9_factura', 'aereo_k9_factura_lineas' => 'k9_factura_linea'] as $tabla => $entidad) {
            ProteccionSinBorrado::aplicar($tabla);
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    /** Quita las tablas (solo para deshacer en desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('aereo_k9_factura_lineas');
        Schema::dropIfExists('aereo_k9_facturas');
        Schema::dropIfExists('aereo_k9_bloques');
        Schema::dropIfExists('aereo_k9_dias');
    }
};
