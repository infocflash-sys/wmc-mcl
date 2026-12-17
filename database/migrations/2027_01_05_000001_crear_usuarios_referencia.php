<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * USUARIOS DE LA PLATAFORMA DE REFERENCIA: guarda, por cada usuario migrado, lo que traia MCL (rol original, modulos, rol de Avianca,
 * proveedor de transporte) para no perder nada aunque no haya un rol equivalente en esta plataforma. Nunca guarda claves: las de MCL
 * (Firebase Auth) no se pueden ni se deben copiar; los usuarios migrados entran con una clave que fija el administrador.
 */
return new class extends Migration
{
    /** Crea la tabla con su estado, autoria y proteccion contra borrado. */
    public function up(): void
    {
        Schema::create('usuarios_referencia', function (Blueprint $t) {
            $t->id();
            $t->foreignId('usuario_id')->constrained('usuarios');
            $t->string('rol_origen', 30);                               // admin, gerente, client, viewer, super_agent, accounting...
            $t->string('modulos', 120)->nullable();                     // airfreight,seafreight,warehouse_services,avianca (separados por coma)
            $t->string('av_rol', 30)->nullable();                       // rol dentro de Avianca (super_agent, counter...)
            $t->string('cliente_origen_id', 40)->nullable();            // client_id de la referencia (puede ser de almacen)
            $t->string('proveedor_origen_id', 40)->nullable();          // vendor de transporte, si es usuario de proveedor
            $t->boolean('debe_cambiar_clave_origen')->default(false);
            $t->string('observacion', 200)->nullable();                 // por que quedo sin rol o bloqueado
            $t->foreignId('estado_id')->constrained('estados');
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->string('origen_id', 60)->nullable()->unique('usuarios_referencia_origen_unico');
            $t->unique('usuario_id', 'usuarios_referencia_usuario_unico');
        });
        ProteccionSinBorrado::aplicar('usuarios_referencia');
        ProteccionTransiciones::aplicar('usuarios_referencia', 'registro_replica');
    }

    /** Quita la tabla (solo desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('usuarios_referencia');
    }
};
