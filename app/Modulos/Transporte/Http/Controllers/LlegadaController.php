<?php

namespace App\Modulos\Transporte\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Transporte\Modelos\Llegada;
use App\Modulos\Transporte\Modelos\Proveedor;
use App\Modulos\Transporte\Servicios\ServicioTransporte;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** LLEGADAS DE CAMIONES a la bodega: lista por dia, registro manual y marca de duplicada (con motivo; nada se borra). */
class LlegadaController extends Controller
{
    /** Lista filtrada por dia y proveedor, con el total del dia. */
    public function index(Request $peticion): View
    {
        $q = Llegada::with(['proveedor', 'estado'])->orderByDesc('dia')->orderByDesc('hora');
        $peticion->filled('dia') && $q->whereDate('dia', $peticion->dia);
        $peticion->filled('proveedor_id') && $q->where('proveedor_id', $peticion->proveedor_id);

        return view('transporte.llegadas.index', ['llegadas' => $q->paginate(50)->withQueryString(), 'proveedores' => Proveedor::orderBy('nombre')->get(['id', 'nombre'])]);
    }

    /** Registro manual de una llegada. */
    public function store(Request $peticion, ServicioTransporte $s): RedirectResponse
    {
        $d = $peticion->validate(['dia' => ['required', 'date'], 'hora' => ['nullable', 'date_format:H:i'], 'proveedor_id' => ['nullable', 'exists:trp_proveedores,id'], 'equipo' => ['nullable', 'in:bup,loose,flat']]);
        $s->registrarLlegada($d);

        return back()->with('ok', 'Llegada registrada.');
    }

    /** Marca una llegada como duplicada (motivo obligatorio). */
    public function duplicada(Request $peticion, int $id): RedirectResponse
    {
        $motivo = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:160']])['motivo'];
        $l = Llegada::findOrFail($id);
        $l->cambiarEstado('duplicada', $motivo);
        $l->update(['motivo' => $motivo]);

        return back()->with('ok', 'Llegada marcada como duplicada.');
    }
}
