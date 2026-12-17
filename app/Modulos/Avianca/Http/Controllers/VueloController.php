<?php

namespace App\Modulos\Avianca\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Avianca\Modelos\AviVuelo;
use App\Modulos\Avianca\Modelos\LiquidacionVuelo;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * VUELOS DE HANDLING (Avianca/Tampa): alta, ficha, despacho, cancelacion y reapertura. Un vuelo nunca se borra: se cancela con motivo.
 * Solo los despachados se liquidan; uno ya incluido en una liquidacion no anulada no se puede reabrir ni cancelar.
 */
class VueloController extends Controller
{
    /** Lista con filtros de numero, estado y rango de fechas de salida. */
    public function index(Request $peticion): View
    {
        $q = AviVuelo::with('estado')->withCount(['guias'])->withSum('guias', 'peso_bruto_kg')->orderByDesc('salida_en');
        $peticion->filled('q') && $q->where('numero_vuelo', 'like', '%' . trim($peticion->q) . '%');
        $peticion->filled('estado') && $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));
        $peticion->filled('desde') && $q->whereDate('salida_en', '>=', $peticion->desde);
        $peticion->filled('hasta') && $q->whereDate('salida_en', '<=', $peticion->hasta);

        return view('avianca.vuelos.index', ['vuelos' => $q->paginate(30)->withQueryString()]);
    }

    /** Alta del vuelo en estado abierto. */
    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate(['numero_vuelo' => ['required', 'string', 'max:20'], 'salida_en' => ['required', 'date'], 'origen' => ['nullable', 'alpha', 'size:3'],
            'destino' => ['nullable', 'alpha', 'size:3']]);
        $v = AviVuelo::create(['numero_vuelo' => strtoupper($d['numero_vuelo']), 'salida_en' => $d['salida_en'], 'origen' => strtoupper($d['origen'] ?? 'MIA'),
            'destino' => isset($d['destino']) ? strtoupper($d['destino']) : null, 'estado_id' => Estado::idDe('avi_vuelo', 'abierto')]);

        return redirect()->route('avianca.vuelos.show', $v->id)->with('ok', 'Vuelo creado.');
    }

    /** Ficha: guias activas (con kilos facturables), etiquetas de pallet y estado de liquidacion. */
    public function show(int $id): View
    {
        $vuelo = AviVuelo::with(['estado', 'guias.estado', 'palletTags.estado', 'palletTags.lineas'])->findOrFail($id);
        $liquidado = LiquidacionVuelo::where('vuelo_id', $id)->whereHas('liquidacion', fn ($l) => $l->whereHas('estado', fn ($e) => $e->where('codigo', '!=', 'anulada')))->with('liquidacion')->first();

        return view('avianca.vuelos.show', ['vuelo' => $vuelo, 'liquidado' => $liquidado, 'servicio' => app(\App\Modulos\Avianca\Servicios\ServicioLiquidacion::class)]);
    }

    /** Cambia el estado del vuelo (despachar / cancelar / reabrir); cancelar y reabrir piden motivo y no valen si ya se liquido. */
    public function cambiar(Request $peticion, int $id, string $accion): RedirectResponse
    {
        $vuelo = AviVuelo::findOrFail($id);
        $destino = ['despachar' => 'despachado', 'cancelar' => 'cancelado', 'reabrir' => 'abierto'][$accion] ?? abort(404);
        $motivo = $accion === 'despachar' ? null : $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']])['motivo'];
        try {
            if ($accion !== 'despachar' && LiquidacionVuelo::where('vuelo_id', $id)->whereHas('liquidacion', fn ($l) => $l->whereHas('estado', fn ($e) => $e->where('codigo', '!=', 'anulada')))->exists()) {
                throw new OperacionNoPermitida('El vuelo ya está en una liquidación: anularla antes de cambiar el vuelo.');
            }
            $vuelo->cambiarEstado($destino, $motivo);
            $accion === 'cancelar' && $vuelo->update(['motivo_cancelacion' => $motivo]);
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Vuelo ' . $destino . '.');
    }
}
