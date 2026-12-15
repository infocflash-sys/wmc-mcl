<?php

namespace App\Nucleo\Concerns;

use App\Nucleo\Estados\Estado;
use App\Nucleo\Estados\HistorialEstado;
use App\Nucleo\Estados\Transiciones;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * REGLA DEL PROYECTO: NUNCA SE BORRA UN ELEMENTO, SE CAMBIA SU ESTADO.
 *
 * Este rasgo:
 *  - bloquea el borrado en la aplicacion (la base tambien lo bloquea con triggers);
 *  - entrega `cambiarEstado()`, UNICA via permitida para cambiar el estado: valida la maquina de estados
 *    (`estado_transiciones`), exige motivo cuando corresponde y escribe el historial;
 *  - escribe la fila inicial del historial cuando se crea el elemento.
 *
 * El modelo debe definir `protected string $entidadEstados = 'usuario';` para saber
 * con que tipo de elemento buscar sus estados en la tabla `estados`.
 * Debe usarse junto con el rasgo `Auditable` (comparte el motivo del cambio).
 */
trait SinBorrado
{
    /** true solo mientras `cambiarEstado()` guarda: evita que se cambie `estado_id` "por la ventana". */
    protected bool $cambioEstadoAutorizado = false;

    public static function bootSinBorrado(): void
    {
        // Cualquier intento de ->delete() (individual o por consulta) termina aqui.
        static::deleting(function ($modelo) {
            throw new OperacionNoPermitida(
                'No se puede borrar ' . class_basename($modelo) . ' #' . $modelo->getKey() . ': cambie su estado.'
            );
        });

        // Alta: primera fila de la linea de tiempo (estado anterior = null).
        static::created(function ($modelo) {
            $modelo->escribirHistorial(null, (int) $modelo->estado_id, null);
        });

        // Un `estado_id` modificado sin pasar por cambiarEstado() se rechaza: se saltaria la maquina de estados.
        static::updating(function ($modelo) {
            if ($modelo->isDirty('estado_id') && ! $modelo->cambioEstadoAutorizado) {
                throw new OperacionNoPermitida('El estado solo se cambia con cambiarEstado().');
            }
        });
    }

    /** Tipo de elemento con el que se buscan sus estados y transiciones (ej. 'cliente'). */
    public function entidadDeEstados(): string
    {
        return $this->entidadEstados;
    }

    /** Relacion con el estado actual del elemento. */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'estado_id');
    }

    /** Linea de tiempo de estados del elemento (mas reciente primero). */
    public function historialEstados()
    {
        return HistorialEstado::where('entidad', $this->entidadEstados)
            ->where('entidad_id', $this->getKey())
            ->orderByDesc('id');
    }

    /**
     * Cambia el estado del elemento (la forma correcta de "dar de baja" o avanzar una etapa).
     * Valida la transicion, exige el motivo si la regla lo pide y deja rastro en historial y auditoria.
     *
     * @throws \App\Nucleo\Excepciones\TransicionNoPermitida
     */
    public function cambiarEstado(string $codigoEstado, ?string $motivo = null): void
    {
        $anterior = (int) $this->estado_id;
        $nuevo = Estado::idDe($this->entidadEstados, $codigoEstado);

        if ($anterior === $nuevo) {
            return; // ya esta en ese estado: nada que hacer ni registrar
        }

        // 1) Regla de negocio (la base la vuelve a validar con su trigger).
        Transiciones::validar($this->entidadEstados, $anterior, $nuevo, $motivo);

        // 2) Cambio + historial en una sola transaccion: o quedan los dos o ninguno.
        DB::transaction(function () use ($nuevo, $anterior, $motivo) {
            $this->motivoAuditoria = $motivo;
            $this->cambioEstadoAutorizado = true;
            try {
                $this->estado_id = $nuevo;
                $this->save();
            } finally {
                $this->cambioEstadoAutorizado = false;
            }
            $this->escribirHistorial($anterior, $nuevo, $motivo);
        });
    }

    /**
     * FORZADO DE ESTADO (contingencia): cambia el estado salteando la maquina de estados. Solo lo llama
     * ServicioCorrecciones, que ya comprobo permiso, motivo y puntos de no retorno. Deja la variable de sesion
     * @wms_correccion en 1 unicamente durante el guardado (el trigger de la base la respeta) y la vuelve a cero siempre.
     * Queda en el historial de estados y en la auditoria marcado como [FORZADO].
     */
    public function forzarEstado(string $codigoEstado, string $motivo): void
    {
        $anterior = (int) $this->estado_id;
        $nuevo = Estado::idDe($this->entidadEstados, $codigoEstado);
        if ($anterior === $nuevo) {
            return;
        }

        DB::transaction(function () use ($nuevo, $anterior, $motivo) {
            $this->motivoAuditoria = '[FORZADO] ' . $motivo;
            $this->cambioEstadoAutorizado = true;
            DB::statement('SET @wms_correccion = 1');
            try {
                $this->estado_id = $nuevo;
                $this->save();
            } finally {
                DB::statement('SET @wms_correccion = 0');
                $this->cambioEstadoAutorizado = false;
            }
            $this->escribirHistorial($anterior, $nuevo, '[FORZADO] ' . $motivo);
        });
    }

    /** Filtra por estado: `Usuario::conEstado('activo')->get()`. */
    public function scopeConEstado(Builder $consulta, string $codigoEstado): Builder
    {
        return $consulta->where($this->getTable() . '.estado_id', Estado::idDe($this->entidadEstados, $codigoEstado));
    }

    /** true si el elemento esta en el estado indicado. */
    public function estaEn(string $codigoEstado): bool
    {
        return (int) $this->estado_id === Estado::idDe($this->entidadEstados, $codigoEstado);
    }

    /** Agrega una fila a `historial_estados`. */
    protected function escribirHistorial(?int $anterior, int $nuevo, ?string $motivo): void
    {
        HistorialEstado::create([
            'entidad' => $this->entidadEstados,
            'entidad_id' => $this->getKey(),
            'estado_anterior_id' => $anterior,
            'estado_nuevo_id' => $nuevo,
            'usuario_id' => Auth::id(),
            'motivo' => $motivo,
        ]);
    }
}
