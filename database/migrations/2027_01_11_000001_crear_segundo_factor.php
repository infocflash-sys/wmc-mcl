<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SEGUNDO FACTOR DE AUTENTICACION (TOTP, pedido del usuario 2026-12-18): obligatorio para administradores y gerentes,
 * opcional para el resto. Se guarda el secreto cifrado en `usuarios` y los codigos de respaldo (de un solo uso, solo su hash)
 * en una tabla propia: un codigo usado pasa a 'usado', nunca se borra.
 */
return new class extends Migration
{
    /** Agrega las columnas del segundo factor a usuarios y crea la tabla de codigos de respaldo. */
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $t) {
            $t->text('totp_secreto')->nullable();                   // cifrado con la clave de la aplicacion
            $t->timestamp('totp_confirmado_en')->nullable();        // vacio = segundo factor no activado
            $t->unsignedBigInteger('totp_ultimo_paso')->nullable(); // ultimo intervalo de 30 s aceptado (evita reutilizar un codigo)
        });
        Schema::create('usuario_codigos_respaldo', function (Blueprint $t) {
            $t->id();
            $t->foreignId('usuario_id')->constrained('usuarios');
            $t->string('codigo_hash', 100);                         // hash del codigo; el codigo en claro se muestra una sola vez
            $t->timestamp('usado_en')->nullable();
            $t->foreignId('estado_id')->constrained('estados');     // disponible | usado
            $t->foreignId('creado_por_id')->nullable()->constrained('usuarios');
            $t->foreignId('actualizado_por_id')->nullable()->constrained('usuarios');
            $t->timestamps();
            $t->index('usuario_id');
        });
        ProteccionSinBorrado::aplicar('usuario_codigos_respaldo');
        ProteccionTransiciones::aplicar('usuario_codigos_respaldo', 'codigo_respaldo');
    }

    /** Quita todo (solo desarrollo). */
    public function down(): void
    {
        Schema::dropIfExists('usuario_codigos_respaldo');
        Schema::table('usuarios', fn (Blueprint $t) => $t->dropColumn(['totp_secreto', 'totp_confirmado_en', 'totp_ultimo_paso']));
    }
};
