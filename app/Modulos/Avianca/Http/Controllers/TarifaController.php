<?php

namespace App\Modulos\Avianca\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Avianca\Modelos\Tarifa;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * TARIFAS DE HANDLING por kg. Una tarifa nueva deja "reemplazada" a la vigente del mismo cliente (queda el historial; las liquidaciones ya
 * hechas conservan la que usaron). Solo modo plano: el escalonado se guarda pero no se aplica (sin confirmar en la referencia).
 */
class TarifaController extends Controller
{
    /** Tarifas con su estado y el alta. */
    public function index(): View
    {
        return view('avianca.tarifas.index', ['tarifas' => Tarifa::with(['cliente', 'estado', 'escalones'])->orderByDesc('id')->get(), 'clientes' => Cliente::orderBy('nombre')->get(['id', 'nombre'])]);
    }

    /** Crea la tarifa vigente y reemplaza la anterior del cliente (todo o nada). */
    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate(['cliente_id' => ['required', 'exists:clientes,id'], 'tarifa_kg' => ['required', 'numeric', 'gt:0', 'max:99'], 'plazo_dias' => ['required', 'integer', 'between:0,180'],
            'vigente_desde' => ['required', 'date'], 'direccion_facturacion' => ['nullable', 'max:200'], 'identificacion_fiscal' => ['nullable', 'max:30']]);
        DB::transaction(function () use ($d) {
            Tarifa::where('cliente_id', $d['cliente_id'])->whereHas('estado', fn ($e) => $e->where('codigo', 'vigente'))->get()->each(function (Tarifa $t) use ($d) {
                $t->cambiarEstado('reemplazada');
                $t->update(['vigente_hasta' => \Carbon\Carbon::parse($d['vigente_desde'])->subDay()->toDateString()]);
            });
            Tarifa::create($d + ['modo' => 'plana', 'plazo_etiqueta' => 'N' . $d['plazo_dias'], 'estado_id' => Estado::idDe('avi_tarifa', 'vigente')]);
        });

        return back()->with('ok', 'Tarifa creada; la anterior quedó reemplazada.');
    }
}
