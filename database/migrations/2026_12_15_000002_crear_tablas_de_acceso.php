<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Estructura de ACCESO: modulos, roles, permisos, usuarios y sus relaciones.
 * Una tabla por concepto, con nombres en español que dicen lo que contienen.
 * Todas llevan `estado_id` (no se borra nada, se cambia de estado).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Modulos del sistema: administracion, aereo, maritimo, almacen (se agregan filas, no codigo).
        Schema::create('modulos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('codigo', 40)->unique();
            $tabla->string('nombre', 80);
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        // Roles: agrupan permisos (administrador, gerente, operador, cliente...).
        Schema::create('roles', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('codigo', 40)->unique();
            $tabla->string('nombre', 80);
            $tabla->string('descripcion', 255)->nullable();
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        // Permisos: una accion concreta sobre un recurso de un modulo. Codigo = modulo.recurso.accion
        Schema::create('permisos', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('modulo_id')->constrained('modulos');
            $tabla->string('codigo', 120)->unique();       // ej. 'administracion.usuarios.ver'
            $tabla->string('nombre', 120);
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        // Usuarios que ingresan al sistema.
        Schema::create('usuarios', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre', 120);
            $tabla->string('email', 160)->unique();
            $tabla->string('clave');                       // hash (bcrypt/argon), nunca texto plano
            $tabla->string('recordar_token', 100)->nullable();
            $tabla->timestamp('ultimo_acceso_en')->nullable();
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
        });

        // El correo es unico SIN distinguir mayusculas/minusculas (PostgreSQL es sensible por defecto).
        DB::statement('CREATE UNIQUE INDEX usuarios_email_unico_ci ON usuarios (lower(email))');

        // Que permisos tiene cada rol. Quitar un permiso = poner la fila en estado 'inactivo'.
        Schema::create('rol_permiso', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('rol_id')->constrained('roles');
            $tabla->foreignId('permiso_id')->constrained('permisos');
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
            $tabla->unique(['rol_id', 'permiso_id']);
        });

        // Que roles tiene cada usuario. Quitar un rol = poner la fila en estado 'inactivo'.
        Schema::create('usuario_rol', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('usuario_id')->constrained('usuarios');
            $tabla->foreignId('rol_id')->constrained('roles');
            $tabla->foreignId('estado_id')->constrained('estados');
            $tabla->timestamps();
            $tabla->unique(['usuario_id', 'rol_id']);
        });

        // Sesiones web (tabla propia del framework, transitoria: se excluye de la regla de no-borrado).
        Schema::create('sessions', function (Blueprint $tabla) {
            $tabla->string('id')->primary();
            $tabla->foreignId('user_id')->nullable()->index();
            $tabla->string('ip_address', 45)->nullable();
            $tabla->text('user_agent')->nullable();
            $tabla->longText('payload');
            $tabla->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        foreach (['sessions', 'usuario_rol', 'rol_permiso', 'usuarios', 'permisos', 'roles', 'modulos'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
