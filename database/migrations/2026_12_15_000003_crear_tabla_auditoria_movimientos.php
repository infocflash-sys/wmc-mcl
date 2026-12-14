<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AUDITORIA de movimientos: bitacora de todo lo que pasa en el sistema.
 * Solo se agregan filas; una vez escrita no se modifica ni se borra
 * (lo garantizan el modelo y, ademas, triggers de la base: ver migracion de proteccion).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria_movimientos', function (Blueprint $tabla) {
            $tabla->id();
            // Quien lo hizo (null = proceso del sistema o intento anonimo).
            $tabla->foreignId('usuario_id')->nullable()->constrained('usuarios');
            $tabla->string('evento', 30);              // crear, modificar, cambio_estado, login, login_fallido, logout, asignar_rol...
            $tabla->string('entidad', 60);             // tabla afectada (ej. 'usuarios')
            $tabla->unsignedBigInteger('entidad_id')->nullable();   // id del elemento afectado
            $tabla->jsonb('valores_anteriores')->nullable();         // como estaba antes
            $tabla->jsonb('valores_nuevos')->nullable();             // como quedo
            $tabla->string('motivo', 255)->nullable();              // por que (en cambios de estado desde pantalla)
            $tabla->string('direccion_ip', 45)->nullable();
            $tabla->string('agente_usuario', 255)->nullable();
            $tabla->string('ruta', 255)->nullable();
            $tabla->timestampTz('created_at', 6)->useCurrent();       // sin updated_at: nunca se actualiza

            $tabla->index(['entidad', 'entidad_id']);
            $tabla->index(['usuario_id', 'created_at']);
            $tabla->index(['evento', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria_movimientos');
    }
};
