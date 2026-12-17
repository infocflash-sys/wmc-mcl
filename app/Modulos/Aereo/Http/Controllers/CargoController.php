<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Maestros\Modelos\Cliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantalla "Cargos": liquidacion previa por cliente y vuelo, con totales y descarte (con motivo) de cargos pendientes. */
class CargoController extends Controller
{
    /** Lista de cargos con filtros por cliente, estado y vuelo, y totales por estado. */
    public function index(Request $peticion): View
    {
        $q = Cargo::with(["cliente", "guia", "vuelo", "concepto", "estado"])->orderByDesc('despachado_en');
        if ($peticion->filled('cliente_id')) {
            $q->where('cliente_id', (int) $peticion->cliente_id);
        }
        if ($peticion->filled('estado')) {
            $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));
        }
        if ($peticion->filled('vuelo')) {
            $q->whereHas('vuelo', fn ($v) => $v->where('numero_vuelo', 'like', '%' . $peticion->vuelo . '%'));
        }
        $totales = (clone $q)->reorder()->join('estados', 'estados.id', '=', 'aereo_cargos.estado_id')
            ->selectRaw('estados.codigo c, count(*) n, sum(monto) t')->groupBy('estados.codigo')->get()->keyBy('c');

        return view('aereo.cargos.index', ['cargos' => $q->paginate(50)->withQueryString(), 'totales' => $totales, 'clientes' => Cliente::orderBy('nombre')->get(['id', 'nombre']), "conceptos" => \App\Modulos\Aereo\Modelos\TarifaConcepto::orderBy("nombre")->get(["id", "nombre"])]);
    }

    /** Descarta un cargo pendiente; el motivo es obligatorio y queda en el historial. */
    public function descartar(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']]);
        $cargo = Cargo::findOrFail($id);
        $cargo->motivo_descarte = $d['motivo'];
        $cargo->es_activo = null;
        $cargo->cambiarEstado('descartado', $d['motivo']);

        return back()->with('ok', 'Cargo descartado.');
    }
}
