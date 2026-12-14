<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalogo central de ESTADOS.
 *
 * Regla del proyecto: NUNCA se borra un elemento, se le cambia el estado.
 * Cada tabla de negocio apunta a esta tabla con su columna `estado_id`.
 * `entidad` indica a que tipo de elemento aplica el estado (usuario, rol, vuelo...),
 * asi cada modulo nuevo agrega sus propios estados sin tocar los existentes (evolutivo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estados', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('entidad', 50);                 // tipo de elemento: 'usuario', 'rol', 'vuelo'...
            $tabla->string('codigo', 40);                  // codigo estable para el programa: 'activo', 'inactivo'...
            $tabla->string('nombre', 80);                  // texto para mostrar a las personas
            $tabla->boolean('es_final')->default(false);   // true = estado del que ya no se vuelve (ej. 'anulado')
            $tabla->timestamps();

            $tabla->unique(['entidad', 'codigo']);         // un codigo no se repite dentro de la misma entidad
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estados');
    }
};
