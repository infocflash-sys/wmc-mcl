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

    public static function bootAuditable(): void
    {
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
            $ignorar = array_merge(['updated_at'], $modelo->auditoriaIgnorar ?? []);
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
        unset($datos['recordar_token']);

        return $datos;
    }
}
