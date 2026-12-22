<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\UldDevolucion;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Devoluciones de ULD a la aerolinea: lista, alta con la lista de ULD, ficha y anulacion con motivo. */
class UldDevolucionController extends Controller
{
    /** Lista con cantidad de ULD declaradas y cargadas. */
    public function index(): View
    {
        return view('aereo.uld_devoluciones.index', ['devoluciones' => UldDevolucion::with('estado')->withCount('ulds')->orderByDesc('devuelta_en')->paginate(40)]);
    }

    /** Registra una devolucion; las ULD se escriben una por linea (o separadas por coma). */
    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate([
            'devuelta_en' => ['required', 'date'], 'recibido_por' => ['nullable', 'string', 'max:120'], 'destino' => ['nullable', 'string', 'max:160'], 'clientes' => ['nullable', 'string', 'max:255'],
            'total_declarado' => ['nullable', 'integer', 'min:0'], 'notas' => ['nullable', 'string', 'max:500'], 'ulds' => ['required', 'string', 'max:5000'],
        ]);
        $numeros = preg_split('/[\s,;]+/', $d['ulds'], -1, PREG_SPLIT_NO_EMPTY);
        unset($d['ulds']);
        $dev = UldDevolucion::create($d + ['fuente' => 'manual', 'estado_id' => Estado::idDe('uld_devolucion', 'vigente')]);
        $dev->agregarUlds($numeros);

        return redirect()->route('aereo.uld_devoluciones.show', $dev->id)->with('ok', 'Devolución registrada.');
    }

    /** Ficha con sus ULD. */
    public function show(int $id): View
    {
        return view('aereo.uld_devoluciones.show', ['d' => UldDevolucion::with(['estado', 'ulds.entradasManuales'])->findOrFail($id)]);
    }

    /** Anula la devolucion (motivo obligatorio). */
    public function anular(Request $peticion, int $id): RedirectResponse
    {
        $m = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']]);
        UldDevolucion::findOrFail($id)->cambiarEstado('anulada', $m['motivo']);

        return back()->with('ok', 'Devolución anulada.');
    }
}
