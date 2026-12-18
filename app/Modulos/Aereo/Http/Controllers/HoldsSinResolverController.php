<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\Hold;
use Illuminate\View\View;

/**
 * TABLERO DE HOLDS SIN RESOLVER (defecto #10 de la referencia: 137 de 172 holds sin completar, con mediana de 221 dias, sin que nada avisara).
 * Cada hold abierto (no completado) se clasifica por los dias desde que se informo: en plazo / vencido / abandonado.
 * Los plazos son un criterio propio de la plataforma nueva (la referencia no tiene SLA), ajustables en las constantes.
 */
class HoldsSinResolverController extends Controller
{
    /** Dias hasta los que un hold abierto esta "en plazo". */
    public const PLAZO_DIAS = 3;

    /** Dias a partir de los cuales un hold abierto se considera abandonado. */
    public const ABANDONO_DIAS = 14;

    /** Clasifica los holds abiertos por antiguedad y los lista del mas viejo al mas nuevo. */
    public function index(): View
    {
        $holds = Hold::with(['guia.booking.cliente', 'guia.booking.vuelo', 'estado'])->whereHas('estado', fn ($e) => $e->where('codigo', '!=', 'completado'))->orderBy('created_at')->get()
            ->each(function (Hold $h) {
                $h->dias = (int) $h->created_at->diffInDays(now());
                $h->semaforo = $h->dias > self::ABANDONO_DIAS ? 'abandonado' : ($h->dias > self::PLAZO_DIAS ? 'vencido' : 'en plazo');
            });

        return view('aereo.holds.sin_resolver', ['holds' => $holds, 'resumen' => $holds->countBy('semaforo'), 'plazo' => self::PLAZO_DIAS, 'abandono' => self::ABANDONO_DIAS]);
    }
}
