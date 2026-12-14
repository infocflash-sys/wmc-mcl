<?php

namespace App\Nucleo\Concerns;

use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * REGLA DEL PROYECTO: NUNCA SE BORRA UN ELEMENTO, SE CAMBIA SU ESTADO.
 *
 * Este rasgo bloquea el borrado en la aplicacion y entrega `cambiarEstado()`.
 * (El borrado tambien esta bloqueado en la base de datos con triggers.)
 *
 * El modelo debe definir `protected string $entidadEstados = 'usuario';` para saber
 * con que tipo de elemento buscar sus estados en la tabla `estados`.
 */
trait SinBorrado
{
    public static function bootSinBorrado(): void
    {
        // Cualquier intento de ->delete() (individual o por consulta) termina aqui.
        static::deleting(function ($modelo) {
            throw new OperacionNoPermitida(
                'No se puede borrar ' . class_basename($modelo) . ' #' . $modelo->getKey() . ': cambie su estado.'
            );
        });
    }

    /** Relacion con el estado actual del elemento. */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'estado_id');
    }

    /**
     * Cambia el estado del elemento (la forma correcta de "dar de baja").
     * La auditoria registra el antes, el despues y el motivo.
     */
    public function cambiarEstado(string $codigoEstado, ?string $motivo = null): void
    {
        $this->motivoAuditoria = $motivo;
        $this->estado_id = Estado::idDe($this->entidadEstados, $codigoEstado);
        $this->save();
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
}
