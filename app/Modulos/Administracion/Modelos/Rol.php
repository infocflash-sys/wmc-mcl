<?php

namespace App\Modulos\Administracion\Modelos;

use App\Nucleo\Auditoria\ServicioAuditoria;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Un rol: conjunto de permisos que se asigna a usuarios (administrador, gerente, operador, cliente).
 * Estados: activo, inactivo.
 */
class Rol extends Model
{
    use Auditable, SinBorrado;

    protected $table = 'roles';
    protected string $entidadEstados = 'rol';
    protected $fillable = ['codigo', 'nombre', 'descripcion', 'ambito', 'estado_id'];

    /** Roles del sistema: no se desactivan ni se les quitan permisos (garantizan que siempre haya quien administre). */
    public const PROTEGIDOS = ['administrador'];

    public function esProtegido(): bool
    {
        return in_array($this->codigo, self::PROTEGIDOS, true);
    }

    /** Todas las asignaciones de permisos (activas e inactivas); `estado_id` del pivote dice cual vale. */
    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'rol_permiso', 'rol_id', 'permiso_id')
            ->withPivot('estado_id')->withTimestamps();
    }

    /** Da un permiso al rol (si estaba quitado, lo reactiva). Queda en auditoria. */
    public function otorgarPermiso(Permiso $permiso): void
    {
        $this->fijarEstadoPermiso($permiso, 'activo');
    }

    /** Quita un permiso al rol: NO borra la fila, la pasa a 'inactivo'. Queda en auditoria. */
    public function retirarPermiso(Permiso $permiso): void
    {
        $this->fijarEstadoPermiso($permiso, 'inactivo');
    }

    /**
     * Otorga o quita un permiso al rol sin borrar la fila (pasa a inactivo). Un rol de cliente solo
     * admite permisos externos. Anota quien lo hizo en la fila y en la auditoria.
     */
    private function fijarEstadoPermiso(Permiso $permiso, string $codigoEstado): void
    {
        // Un rol de cliente solo admite permisos marcados como externos (seguros para un cliente): jamas uno interno.
        if ($codigoEstado === 'activo' && $this->ambito === 'cliente' && ! $permiso->externo) {
            throw new \App\Nucleo\Excepciones\OperacionNoPermitida("El rol de cliente no admite el permiso interno «{$permiso->codigo}».");
        }
        $nuevo = Estado::idDe('asignacion', $codigoEstado);
        $actual = $this->permisos()->where('permisos.id', $permiso->id)->first()?->pivot->estado_id;

        if ($actual === null) {
            if ($codigoEstado === 'inactivo') {
                return; // nunca tuvo ese permiso: no se crea una fila "quitada" sin sentido
            }
            $this->permisos()->attach($permiso->id, ['estado_id' => $nuevo, 'creado_por_id' => \Illuminate\Support\Facades\Auth::id(), 'actualizado_por_id' => \Illuminate\Support\Facades\Auth::id()]);
        } elseif ((int) $actual !== $nuevo) {
            $this->permisos()->updateExistingPivot($permiso->id, ['estado_id' => $nuevo, 'actualizado_por_id' => \Illuminate\Support\Facades\Auth::id()]);
        } else {
            return; // ya estaba asi: nada que registrar
        }

        ServicioAuditoria::registrar(
            $codigoEstado === 'activo' ? 'otorgar_permiso' : 'retirar_permiso',
            'rol_permiso',
            $this->id,
            null,
            ['rol' => $this->codigo, 'permiso' => $permiso->codigo],
        );
    }
}
