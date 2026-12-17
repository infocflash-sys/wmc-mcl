<?php

namespace App\Nucleo\Correcciones;

use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Motor de CORRECCION CONTROLADA: permite corregir datos o forzar un estado de un registro ya cargado, con autonomia
 * (sin pedir cambios en la base), pero con todas las defensas:
 *   1. solo campos de una lista blanca que declara cada modulo (`definiciones`);
 *   2. punto de no retorno: si una regla activa lo bloquea (estado propio o de una entidad relacionada), no se corrige;
 *   3. cada campo se valida (tipo, rango y regla de negocio del modulo);
 *   4. todo ocurre en una transaccion con el registro bloqueado, con motivo, y queda en el libro `correcciones`
 *      (inmutable) y en la auditoria general;
 *   5. el forzado de estado se salta SOLO la maquina de estados (no los puntos de no retorno) y queda en el historial.
 * Los permisos los comprueba el controlador (cada entidad declara el suyo).
 */
class ServicioCorrecciones
{
    /** Todas las definiciones registradas por los modulos (config/correcciones.php lista las clases proveedoras). */
    public static function definiciones(): array
    {
        $todas = [];
        foreach (config('correcciones.proveedores', []) as $clase) {
            $todas = array_merge($todas, $clase::definiciones());
        }

        return $todas;
    }

    public static function definicion(string $entidad): array
    {
        return self::definiciones()[$entidad] ?? abort(404);
    }

    /** Descripciones de los puntos de no retorno que hoy bloquean corregir `$campo` (o '_estado') de este registro. */
    public static function bloqueos(Model $registro, string $entidad, ?string $campo = null): array
    {
        $def = self::definicion($entidad);
        $reglas = PuntoNoRetorno::where('entidad_objetivo', $entidad)->conEstado('activo')->get();
        $bloqueos = [];
        foreach ($reglas as $regla) {
            $contexto = isset($def['contextos'][$regla->entidad_estado]) ? $def['contextos'][$regla->entidad_estado]($registro) : null;
            $aplicaAlCampo = $regla->campo === null || $regla->campo === $campo;
            if ($contexto && (int) $contexto->estado_id === (int) $regla->estado_bloqueante_id && $aplicaAlCampo) {
                $bloqueos[] = $regla->descripcion;
            }
        }

        return array_values(array_unique($bloqueos));
    }

    /**
     * Aplica los cambios de campos. Devuelve la lista de campos efectivamente cambiados.
     *
     * @param array<string,mixed> $nuevos campo => valor nuevo (los que no cambian se ignoran)
     * @throws OperacionNoPermitida|ValidationException
     */
    public static function aplicar(string $entidad, int $id, array $nuevos, string $motivo, ?int $revierte = null): array
    {
        $def = self::definicion($entidad);

        return DB::transaction(function () use ($def, $entidad, $id, $nuevos, $motivo, $revierte) {
            $registro = $def['modelo']::lockForUpdate()->findOrFail($id);
            $cambios = [];
            foreach ($def['campos'] as $campo => $cfg) {
                if (! array_key_exists($campo, $nuevos)) {
                    continue;
                }
                $valor = self::normalizar($cfg['tipo'], $nuevos[$campo]);
                $actual = self::normalizar($cfg['tipo'], $registro->{$campo});
                if (! self::iguales($cfg['tipo'], $actual, $valor)) {
                    $cambios[$campo] = ['antes' => $actual, 'despues' => $valor];
                }
            }
            if (! $cambios) {
                throw new OperacionNoPermitida('No hay cambios para aplicar: los valores son iguales a los actuales.');
            }

            foreach ($cambios as $campo => $c) {
                if ($bloqueos = self::bloqueos($registro, $entidad, $campo)) {
                    throw new OperacionNoPermitida('Punto de no retorno: ' . implode(' ', $bloqueos));
                }
                $v = Validator::make([$campo => $c['despues']], [$campo => $def['campos'][$campo]['reglas'] ?? []], [], [$campo => $def['campos'][$campo]['etiqueta']]);
                if ($v->fails()) {
                    throw ValidationException::withMessages([$campo => $v->errors()->first($campo)]);
                }
                if (isset($def['validar']) && ($error = $def['validar']($registro, $campo, $c['despues']))) {
                    throw ValidationException::withMessages([$campo => $error]);
                }
            }

            foreach ($cambios as $campo => $c) {
                $registro->{$campo} = $c['despues'];
            }
            $registro->conMotivoAuditoria('[CORRECCION] ' . $motivo)->save();

            foreach ($cambios as $campo => $c) {
                self::registrar($entidad, $registro->getKey(), $campo, $c['antes'], $c['despues'], $motivo, $revierte);
                if (isset($def['despues'])) {
                    $def['despues']($registro, $campo, $c['antes']);
                }
            }

            return array_keys($cambios);
        });
    }

    /**
     * Re-sube un documento (nueva version, la anterior queda "reemplazado") de un registro que admite documentos.
     * Respeta los puntos de no retorno (sin campo = vale para todo) y deja el movimiento en el libro de correcciones.
     */
    public static function reemplazarDocumento(string $entidad, int $id, string $tipo, \Illuminate\Http\UploadedFile $archivo, string $motivo): void
    {
        $def = self::definicion($entidad);
        DB::transaction(function () use ($def, $entidad, $id, $tipo, $archivo, $motivo) {
            $registro = $def['modelo']::lockForUpdate()->findOrFail($id);
            if (! method_exists($registro, 'documentos')) {
                throw new OperacionNoPermitida('Este registro no admite documentos.');
            }
            if ($bloqueos = self::bloqueos($registro, $entidad, '_documento')) {
                throw new OperacionNoPermitida('Punto de no retorno: ' . implode(' ', $bloqueos));
            }
            $anterior = $registro->documentoVigente($tipo);
            $nuevo = \App\Nucleo\Documentos\ServicioDocumentos::subir($registro, $tipo, $archivo);
            self::registrar($entidad, $registro->getKey(), 'documento:' . $tipo, $anterior ? 'v' . $anterior->version . ' · ' . $anterior->nombre_original : null, 'v' . $nuevo->version . ' · ' . $nuevo->nombre_original, $motivo);
        });
    }

    /** Fuerza el estado de un registro por fuera del circuito (respeta los puntos de no retorno). */
    public static function forzarEstado(string $entidad, int $id, string $codigoEstado, string $motivo, ?int $revierte = null): void
    {
        $def = self::definicion($entidad);

        DB::transaction(function () use ($def, $entidad, $id, $codigoEstado, $motivo, $revierte) {
            $registro = $def['modelo']::lockForUpdate()->findOrFail($id);
            if ($bloqueos = self::bloqueos($registro, $entidad, '_estado')) {
                throw new OperacionNoPermitida('Punto de no retorno: ' . implode(' ', $bloqueos));
            }
            $destino = Estado::where('entidad', $registro->entidadDeEstados())->where('codigo', $codigoEstado)->first();
            if (! $destino || ! $destino->activo) {
                throw new OperacionNoPermitida('El estado indicado no existe o está desactivado.');
            }
            if ((int) $registro->estado_id === (int) $destino->id) {
                throw new OperacionNoPermitida('El registro ya está en ese estado.');
            }
            $anterior = $registro->estado->codigo;
            $registro->forzarEstado($codigoEstado, $motivo);
            self::registrar($entidad, $registro->getKey(), '_estado', $anterior, $codigoEstado, $motivo, $revierte);
            if (isset($def['despues'])) {
                $def['despues']($registro, '_estado', $anterior);
            }
        });
    }

    /**
     * Por que NO se puede revertir una correccion (o null si es seguro). Reglas:
     *  - ya fue revertida (la reversion se puede revertir de nuevo, la original no);
     *  - el registro cambio despues: el dato (o el estado) ya no vale lo que dejo esa correccion;
     *  - hay un punto de no retorno activo; o el campo ya no es corregible.
     */
    public static function motivoNoRevertible(Correccion $c): ?string
    {
        if ($c->reversion()) {
            return 'Ya fue revertida.';
        }
        $def = self::definicion($c->entidad);
        $registro = $def['modelo']::find($c->registro_id);
        if (! $registro) {
            return 'El registro ya no existe.';
        }
        if ($bloqueos = self::bloqueos($registro, $c->entidad, $c->campo)) {
            return implode(' ', $bloqueos);
        }
        if ($c->campo === '_estado') {
            $hoy = $registro->estado->codigo;

            return $hoy === $c->valor_nuevo ? null : "El estado cambió después (hoy: {$hoy}).";
        }
        $cfg = $def['campos'][$c->campo] ?? null;
        if (! $cfg) {
            return 'Ese campo ya no es corregible.';
        }
        $hoy = self::normalizar($cfg['tipo'], $registro->{$c->campo});

        return self::iguales($cfg['tipo'], $hoy, self::normalizar($cfg['tipo'], $c->valor_nuevo)) ? null : 'El dato cambió después de esta corrección (hoy vale ' . (self::texto($hoy) ?? 'vacío') . ').';
    }

    /**
     * Revierte una correccion: vuelve a poner el valor (o el estado) anterior COMO UNA CORRECCION NUEVA que apunta a la
     * original (`revierte_id`). Pasa por las mismas validaciones y puntos de no retorno que cualquier correccion.
     *
     * @throws OperacionNoPermitida|ValidationException
     */
    public static function revertir(int $correccionId, string $motivo): void
    {
        DB::transaction(function () use ($correccionId, $motivo) {
            $c = Correccion::lockForUpdate()->findOrFail($correccionId);
            if ($razon = self::motivoNoRevertible($c)) {
                throw new OperacionNoPermitida('No se puede revertir: ' . $razon);
            }
            $texto = "Reversión de #{$c->id}: {$motivo}";
            if ($c->campo === '_estado') {
                self::forzarEstado($c->entidad, $c->registro_id, (string) $c->valor_anterior, $texto, $c->id);
            } else {
                self::aplicar($c->entidad, $c->registro_id, [$c->campo => $c->valor_anterior], $texto, $c->id);
            }
        });
    }

    /**
     * Agrega una fila al libro de correcciones (valor anterior y nuevo como texto, motivo y autor);
     * revierte_id enlaza una reversion con su original.
     */
    private static function registrar(string $entidad, int $id, string $campo, mixed $antes, mixed $despues, string $motivo, ?int $revierte = null): Correccion
    {
        return Correccion::create([
            'entidad' => $entidad, 'registro_id' => $id, 'campo' => $campo,
            'valor_anterior' => self::texto($antes), 'valor_nuevo' => self::texto($despues), 'motivo' => $motivo,
            'usuario_id' => Auth::id(), 'revierte_id' => $revierte,
        ]);
    }

    private static function texto(mixed $v): ?string
    {
        return $v === null ? null : (is_bool($v) ? ($v ? '1' : '0') : (string) $v);
    }

    /** Lleva el valor al tipo declarado (formularios mandan texto). */
    private static function normalizar(string $tipo, mixed $v): mixed
    {
        if ($v === null || $v === '') {
            return $tipo === 'booleano' ? false : null;
        }

        return match ($tipo) {
            'entero', 'seleccion' => (int) $v,
            'decimal' => round((float) $v, 3),
            'booleano' => filter_var($v, FILTER_VALIDATE_BOOLEAN),
            default => trim((string) $v),
        };
    }

    private static function iguales(string $tipo, mixed $a, mixed $b): bool
    {
        return $tipo === 'decimal' && $a !== null && $b !== null ? abs($a - $b) < 0.0005 : $a === $b;
    }
}
