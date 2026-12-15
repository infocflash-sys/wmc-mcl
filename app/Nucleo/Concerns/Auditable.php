<?php

namespace App\Nucleo\Concerns;

use App\Nucleo\Auditoria\ServicioAuditoria;

/**
 * Hace que un modelo deje rastro automatico en la auditoria al crearse o cambiar.
 *
 * Uso: `use Auditable;` en el modelo. Opcionalmente define:
 *   - $auditoriaEnmascarar: campos cuyo valor NO se guarda (ej. 'clave'); se anota '[modificado]'.
 *   - $auditoriaIgnorar:    campos cuyo cambio no merece registro (ej. 'ultimo_acceso_en').
 */
trait Auditable
{
    /** Motivo del proximo cambio de estado; lo fija `cambiarEstado()` y se consume al auditar. */
    protected ?string $motivoAuditoria = null;

    /** Fija el motivo que se anotara en la auditoria del proximo guardado (ej. aprobaciones desde pantalla). */
    public function conMotivoAuditoria(?string $motivo): static
    {
        $this->motivoAuditoria = $motivo;

        return $this;
    }

    /** Cache por tabla: ¿tiene las columnas de autor? (una consulta por tabla y proceso). */
    private static array $conColumnasDeAutor = [];

    /** Usuario que dio de alta el registro (null = el sistema). */
    public function creadoPor(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Modulos\Administracion\Modelos\Usuario::class, 'creado_por_id');
    }

    /** Usuario que hizo el ultimo cambio real (null = el sistema). */
    public function actualizadoPor(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Modulos\Administracion\Modelos\Usuario::class, 'actualizado_por_id');
    }

    /**
     * Completa QUIEN hizo el alta o el cambio en la propia tabla (junto con created_at / updated_at = CUANDO).
     * En un cambio solo cuenta si se modifico algun campo que la auditoria considera relevante: un ingreso de sesion
     * (ultimo_acceso_en) o el avance de un contador no figuran como "modificado por".
     */
    public function registrarAutor(bool $alta): void
    {
        $tabla = $this->getTable();
        if (! (self::$conColumnasDeAutor[$tabla] ??= \Illuminate\Support\Facades\Schema::hasColumn($tabla, 'creado_por_id'))) {
            return;
        }
        $id = \Illuminate\Support\Facades\Auth::id();
        if ($alta) {
            $this->setAttribute('creado_por_id', $id);
            $this->setAttribute('actualizado_por_id', $id);

            return;
        }
        $ignorar = array_merge(['updated_at', 'creado_por_id', 'actualizado_por_id'], $this->auditoriaIgnorar ?? []);
        if (array_diff_key($this->getDirty(), array_flip($ignorar)) !== []) {
            $this->setAttribute('actualizado_por_id', $id);
        }
    }

    /**
     * Engancha la auditoria al ciclo de vida del modelo: completa el autor al crear o cambiar y
     * registra el alta y cada cambio relevante (antes/despues y motivo).
     */
    public static function bootAuditable(): void
    {
        static::creating(fn ($modelo) => $modelo->registrarAutor(true));
        static::updating(fn ($modelo) => $modelo->registrarAutor(false));

        // Alta de un elemento.
        static::created(function ($modelo) {
            ServicioAuditoria::registrar(
                'crear',
                $modelo->getTable(),
                $modelo->getKey(),
                null,
                $modelo->datosParaAuditoria($modelo->getAttributes()),
            );
        });

        // Cambio de un elemento: guarda solo los campos que cambiaron (antes y despues).
        static::updated(function ($modelo) {
            $ignorar = array_merge(['updated_at', 'actualizado_por_id'], $modelo->auditoriaIgnorar ?? []);
            $cambios = array_diff_key($modelo->getChanges(), array_flip($ignorar));

            if ($cambios === []) {
                return; // solo cambiaron campos irrelevantes
            }

            $antes = array_intersect_key($modelo->getOriginal(), $cambios);

            // Si lo unico que cambio es el estado, es un "cambio_estado"; si no, una "modificacion".
            $evento = array_keys($cambios) === ['estado_id'] ? 'cambio_estado' : 'modificar';

            ServicioAuditoria::registrar(
                $evento,
                $modelo->getTable(),
                $modelo->getKey(),
                $modelo->datosParaAuditoria($antes),
                $modelo->datosParaAuditoria($cambios),
                $modelo->motivoAuditoria,
            );
            $modelo->motivoAuditoria = null;
        });
    }

    /** Enmascara los campos sensibles antes de escribirlos en la bitacora. */
    protected function datosParaAuditoria(array $datos): array
    {
        foreach ($this->auditoriaEnmascarar ?? [] as $campo) {
            if (array_key_exists($campo, $datos)) {
                $datos[$campo] = '[modificado]';
            }
        }
        unset($datos['recordar_token'], $datos['creado_por_id'], $datos['actualizado_por_id']);

        return $datos;
    }
}
