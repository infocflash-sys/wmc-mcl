<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Modelos\TareaIntegracion;
use App\Modulos\Administracion\Servicios\ServicioColaIntegraciones;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantalla de la cola de integraciones con problemas: lista por estado y cierre manual (resuelta o descartada) con motivo. */
class ColaIntegracionesController extends Controller
{
    /** Lista las tareas, las de resolucion manual primero. */
    public function index(): View
    {
        $tareas = TareaIntegracion::with('estado')->orderByRaw("(select codigo from estados where estados.id = integracion_cola.estado_id) = 'manual' desc")->orderByDesc('updated_at')->limit(300)->get();

        return view('administracion.integraciones.index', ['tareas' => $tareas, 'resumen' => $tareas->countBy(fn ($t) => $t->estado->codigo)]);
    }

    /** Cierra una tarea a mano; exige el permiso de resolver y un motivo. */
    public function cerrar(Request $peticion, int $id, ServicioColaIntegraciones $s): RedirectResponse
    {
        abort_unless($peticion->user()->tienePermiso('administracion.integraciones.resolver'), 403);
        $d = $peticion->validate(['como' => ['required', 'in:resuelta,descartada'], 'motivo' => ['required', 'string', 'min:5', 'max:255']]);
        try {
            $s->cerrar(TareaIntegracion::findOrFail($id), $d['como'], $d['motivo']);
        } catch (OperacionNoPermitida $e) {
            return back()->withErrors(['motivo' => $e->getMessage()]);
        }

        return back()->with('ok', 'Tarea cerrada.');
    }
}
