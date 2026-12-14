<?php

use App\Nucleo\Base\ProteccionSinBorrado;
use App\Nucleo\Base\ProteccionTransiciones;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MAQUINA DE ESTADOS EXPLICITA.
 *
 * Corrige un defecto de la plataforma de referencia: ahi el estado real de una operacion estaba repartido
 * en banderas sueltas y cualquier valor podia pasar a cualquier otro. Aqui:
 *  - `estado_transiciones`: en DATOS se declara a que estado puede pasar cada estado (evolutivo: un modulo nuevo
 *    solo agrega filas). Si una entidad no tiene transiciones declaradas, se considera de estado libre.
 *  - `historial_estados`: linea de tiempo relacional (quien, cuando, de que estado a cual, por que) de TODO elemento.
 *    Es la fuente para medir tiempos entre etapas. Solo se agrega: no se modifica ni se borra.
 *  - Un trigger de la base valida las transiciones aunque alguien salte la aplicacion.
 */
return new class extends Migration
{
    /** Tablas de Fase 0 con `estado_id` => entidad con la que se buscan sus transiciones. */
    private array $tablasConEstado = [
        'usuarios' => 'usuario',
        'roles' => 'rol',
        'permisos' => 'permiso',
        'modulos' => 'modulo',
        'rol_permiso' => 'asignacion',
        'usuario_rol' => 'asignacion',
    ];

    public function up(): void
    {
        // Transiciones permitidas: "un elemento de tipo `entidad` puede pasar del estado origen al destino".
        Schema::create('estado_transiciones', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('entidad', 50);
            $tabla->foreignId('estado_origen_id')->constrained('estados');
            $tabla->foreignId('estado_destino_id')->constrained('estados');
            $tabla->boolean('requiere_motivo')->default(true);   // exige explicar el cambio (queda en el historial)
            $tabla->timestamps();

            $tabla->unique(['estado_origen_id', 'estado_destino_id']);
            $tabla->index('entidad');
        });

        // Historial: una fila por cada cambio de estado (y una inicial al crear el elemento).
        Schema::create('historial_estados', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('entidad', 50);                                   // tipo de elemento
            $tabla->unsignedBigInteger('entidad_id');                        // id del elemento (de su tabla)
            $tabla->foreignId('estado_anterior_id')->nullable()->constrained('estados');   // null = alta
            $tabla->foreignId('estado_nuevo_id')->constrained('estados');
            $tabla->foreignId('usuario_id')->nullable()->constrained('usuarios');
            $tabla->string('motivo', 255)->nullable();
            $tabla->timestampTz('created_at', 6)->useCurrent();              // sin updated_at: nunca se modifica

            $tabla->index(['entidad', 'entidad_id', 'created_at']);
        });

        ProteccionSinBorrado::aplicar('estado_transiciones');
        ProteccionSinBorrado::aplicar('historial_estados', tambienUpdate: true);

        // Validacion de transiciones en la base para las tablas que ya tienen estado.
        foreach ($this->tablasConEstado as $tabla => $entidad) {
            ProteccionTransiciones::aplicar($tabla, $entidad);
        }
    }

    public function down(): void
    {
        foreach (array_keys($this->tablasConEstado) as $tabla) {
            ProteccionTransiciones::quitar($tabla);
        }
        ProteccionSinBorrado::quitar('historial_estados');
        ProteccionSinBorrado::quitar('estado_transiciones');
        Schema::dropIfExists('historial_estados');
        Schema::dropIfExists('estado_transiciones');
    }
};
