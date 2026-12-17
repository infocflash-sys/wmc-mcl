<?php

namespace App\Modulos\Transporte\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Transporte\Modelos\ColaChofer;
use App\Modulos\Transporte\Modelos\Proveedor;
use App\Modulos\Transporte\Servicios\ServicioTransporte;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** COLA DE CHOFERES: quien se anuncia en la bodega y a que orden de entrega se lo vincula. Al abrir la pantalla vencen los avisos de mas de 3 horas. */
class ColaController extends Controller
{
    /** Lista con filtro de estado; antes de mostrar vence lo que corresponda. */
    public function index(Request $peticion, ServicioTransporte $s): View
    {
        $s->vencerCola();
        $q = ColaChofer::with(['proveedor', 'estado'])->orderByDesc('anunciado_en');
        $peticion->filled('estado') && $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));

        return view('transporte.cola.index', ['avisos' => $q->paginate(40)->withQueryString(), 'proveedores' => Proveedor::orderBy('nombre')->get(['id', 'nombre'])]);
    }

    /** El chofer se anuncia. */
    public function store(Request $peticion, ServicioTransporte $s): RedirectResponse
    {
        $d = $peticion->validate(['proveedor_id' => ['nullable', 'exists:trp_proveedores,id'], 'chofer_nombre' => ['nullable', 'string', 'max:80']]);
        $s->anunciar($d['proveedor_id'] ?? null, $d['chofer_nombre'] ?? null);

        return back()->with('ok', 'Chofer anunciado: vence en ' . ServicioTransporte::HORAS_COLA . ' horas.');
    }

    /** Vincula el aviso a una orden de entrega (por su numero). */
    public function vincular(Request $peticion, int $id, ServicioTransporte $s): RedirectResponse
    {
        $d = $peticion->validate(['orden_entrega_id' => ['required', 'integer', 'exists:aereo_ordenes_entrega,id']]);
        try {
            $s->vincular(ColaChofer::findOrFail($id), (int) $d['orden_entrega_id']);
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Aviso vinculado a la orden de entrega.');
    }
}
