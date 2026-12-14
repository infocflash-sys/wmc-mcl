<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Completa la gestion de usuarios:
 *  - `debe_cambiar_clave`: clave inicial o temporal; el usuario debe cambiarla al ingresar.
 *  - `intentos_fallidos`: contador de fallos consecutivos; al llegar al tope la cuenta pasa a 'bloqueado'.
 *  - `recuperaciones_clave`: solicitudes de "olvide mi clave". Se guarda solo el hash del token y
 *    cada solicitud queda marcada como usada (no se borra nada).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $tabla) {
            $tabla->boolean('debe_cambiar_clave')->default(false)->after('clave');
            $tabla->timestamp('clave_cambiada_en')->nullable()->after('debe_cambiar_clave');
            $tabla->unsignedSmallInteger('intentos_fallidos')->default(0)->after('clave_cambiada_en');
        });

        Schema::create('recuperaciones_clave', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('usuario_id')->constrained('usuarios');
            $tabla->char('token_hash', 64)->unique();      // sha256 del token enviado por correo
            $tabla->timestamp('expira_en');
            $tabla->timestamp('usada_en')->nullable();     // se completa al usarlo o al ser reemplazado
            $tabla->string('ip_solicitud', 45)->nullable();
            $tabla->timestamps();
        });
        ProteccionSinBorrado::aplicar('recuperaciones_clave');
    }

    public function down(): void
    {
        ProteccionSinBorrado::quitar('recuperaciones_clave');
        Schema::dropIfExists('recuperaciones_clave');
        Schema::table('usuarios', function (Blueprint $tabla) {
            $tabla->dropColumn(['debe_cambiar_clave', 'clave_cambiada_en', 'intentos_fallidos']);
        });
    }
};
