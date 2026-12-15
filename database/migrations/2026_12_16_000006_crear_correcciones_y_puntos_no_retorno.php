<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CORRECCION CONTROLADA (herramienta de contingencia con autonomia, sin tocar la base a mano).
 *
 *  - `correcciones`: libro inmutable de cada campo corregido (valor anterior y nuevo, motivo, quien). Solo se agrega:
 *    una reversion es OTRA fila que apunta a la original (`revierte_id`), nunca una modificacion.
 *  - `puntos_no_retorno`: reglas editables por el administrador que dicen "desde este estado de esta entidad ya no se
 *    corrige" (ej. guia despachada, vuelo cerrado). Pasado ese punto la correccion se bloquea y solo queda el camino
 *    formal (deshacer el despacho, nota de ajuste, etc.). Se puede apuntar a una entidad relacionada (ej. el vuelo de la guia).
 *  - Los triggers de transicion se regeneran para aceptar el "forzado de estado" autorizado (variable de sesion
 *    @wms_correccion que SOLO fija ServicioCorrecciones durante la transaccion y deja en cero al terminar).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correcciones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('entidad', 50);                          // 'guia', 'booking'...
            $tabla->unsignedBigInteger('registro_id');
            $tabla->string('campo', 60);                            // campo corregido, o '_estado' si fue un forzado de estado
            $tabla->text('valor_anterior')->nullable();
            $tabla->text('valor_nuevo')->nullable();
            $tabla->string('motivo', 500);
            $tabla->foreignId('usuario_id')->nullable()->constrained('usuarios');
            $tabla->foreignId('revierte_id')->nullable()->constrained('correcciones');
            $tabla->timestamp('created_at', 6)->useCurrent();       // sin updated_at: nunca se modifica
            $tabla->index(['entidad', 'registro_id', 'created_at']);
        });
        ProteccionSinBorrado::aplicar('correcciones', tambienUpdate: true);

        Schema::create('puntos_no_retorno', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('entidad_objetivo', 50);                 // lo que se quiere corregir: 'guia'
            $tabla->string('entidad_estado', 50);                   // de quien se mira el estado: 'guia' o 'vuelo' (relacionada)
            $tabla->foreignId('estado_bloqueante_id')->constrained('estados');   // estado a partir del cual se bloquea
            $tabla->string('campo', 60)->nullable();                // null = bloquea todos los campos
            $tabla->string('descripcion', 255);                     // lo que se le muestra a quien intenta corregir
            $tabla->foreignId('estado_id')->constrained('estados'); // activo / inactivo de la regla
            $tabla->timestamps();
            $tabla->index('entidad_objetivo');
        });
        ProteccionSinBorrado::aplicar('puntos_no_retorno');
        ProteccionTransiciones::aplicar('puntos_no_retorno', 'punto_no_retorno');

        ProteccionTransiciones::regenerarTodas();   // incorpora la excepcion @wms_correccion en todos los triggers
    }

    public function down(): void
    {
        ProteccionTransiciones::quitar('puntos_no_retorno');
        ProteccionSinBorrado::quitar('puntos_no_retorno');
        Schema::dropIfExists('puntos_no_retorno');
        ProteccionSinBorrado::quitar('correcciones');
        Schema::dropIfExists('correcciones');
    }
};
