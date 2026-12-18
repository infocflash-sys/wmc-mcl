<?php

namespace App\Modulos\Administracion\Servicios;

use App\Modulos\Administracion\Modelos\TareaIntegracion;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;

/*
 * REGLAS DE LA COLA DE INTEGRACIONES. Un fallo se registra con `fallo()`: suma un intento y programa el siguiente con espera creciente
 * (5 min, 15, 45...; x3 cada vez); al llegar al maximo deja de reintentarse y pasa a "manual" para que una persona lo resuelva.
 * Un exito posterior se informa con `exito()`. Resolver o descartar a mano exige motivo.
 */
class ServicioColaIntegraciones
{
    /** Registra un fallo de una integracion sobre una referencia (crea la tarea o suma un intento). */
    public function fallo(string $integracion, string $referencia, string $error, int $maximo = 5): TareaIntegracion
    {
        $t = TareaIntegracion::firstOrNew(['integracion' => $integracion, 'referencia' => $referencia]);
        if ($t->exists && in_array($t->estado->codigo, ['resuelta', 'descartada'], true)) {
            $t->cambiarEstado('reintentando', 'Volvió a fallar');
        }
        $t->fill(['ultimo_error' => mb_substr($error, 0, 2000), 'intentos' => ((int) $t->intentos) + 1, 'max_intentos' => $maximo]);
        $agotada = $t->intentos >= $t->max_intentos;
        $t->proximo_intento_en = $agotada ? null : now()->addMinutes(5 * 3 ** ($t->intentos - 1));
        $t->estado_id = $t->estado_id ?: Estado::idDe('integracion_tarea', 'reintentando');
        $t->save();
        $agotada && $t->estaEn('reintentando') && $t->cambiarEstado('manual', 'Agotó los reintentos');

        return $t->fresh();
    }

    /** La integracion volvio a funcionar sobre esa referencia: la tarea se cierra como resuelta. */
    public function exito(string $integracion, string $referencia): void
    {
        $t = TareaIntegracion::where('integracion', $integracion)->where('referencia', $referencia)->first();
        $t && ! $t->estaEn('resuelta') && ! $t->estaEn('descartada') && $t->cambiarEstado('resuelta', 'Se procesó correctamente');
    }

    /** Cierra una tarea a mano ("resuelta" o "descartada") con motivo obligatorio. */
    public function cerrar(TareaIntegracion $t, string $como, string $motivo): void
    {
        if (! in_array($como, ['resuelta', 'descartada'], true) || trim($motivo) === '') {
            throw new OperacionNoPermitida('Indique cómo se cierra y el motivo.');
        }
        $t->update(['motivo_resolucion' => mb_substr($motivo, 0, 255), 'proximo_intento_en' => null]);
        $t->cambiarEstado($como, $motivo);
    }

    /** Tareas cuyo proximo intento ya vencio (las toma el proceso que reintenta). */
    public function vencidas()
    {
        return TareaIntegracion::whereHas('estado', fn ($e) => $e->where('codigo', 'reintentando'))->where('proximo_intento_en', '<=', now())->get();
    }
}
