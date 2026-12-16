<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Uld;
use App\Modulos\Aereo\Modelos\UldGuia;
use App\Modulos\Aereo\Modelos\UldTipo;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas del armado de ULD: lista por vuelo, alta, ficha con sus guias, cargar/quitar guias, cerrar y reabrir (con motivo). */
class UldController extends Controller
{
    /** Lista de ULD, filtrable por numero de vuelo y estado. */
    public function index(Request $peticion): View
    {
        $q = Uld::with(['vuelo.aerolinea', 'tipo', 'estado'])->withCount('cargas')->orderByDesc('id');
        if ($peticion->filled('vuelo')) {
            $q->whereHas('vuelo', fn ($v) => $v->where('numero_vuelo', 'like', '%' . $peticion->vuelo . '%'));
        }
        if ($peticion->filled('estado')) {
            $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));
        }
        $vuelos = Vuelo::with('aerolinea')->whereHas('estado', fn ($e) => $e->whereIn('codigo', ['abierto', 'en_proceso', 'reabierto']))->orderByDesc('salida_programada')->limit(100)->get();

        return view('aereo.ulds.index', ['ulds' => $q->paginate(40)->withQueryString(), 'vuelos' => $vuelos, 'tipos' => UldTipo::conEstado('activo')->orderBy('codigo')->get()]);
    }

    /** Crea una ULD abierta para un vuelo operativo. */
    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate([
            'vuelo_id' => ['required', 'integer', 'exists:aereo_vuelos,id'], 'uld_tipo_id' => ['required', 'integer', 'exists:aereo_uld_tipos,id'],
            'numero' => ['required', 'string', 'max:30'], 'destino' => ['nullable', 'string', 'max:10'],
        ]);
        $d['numero'] = strtoupper(trim($d['numero']));
        if (! Vuelo::findOrFail($d['vuelo_id'])->estaOperativo()) {
            return back()->withInput()->with('error', 'El vuelo no está operativo: no se arman ULD.');
        }
        if (Uld::where(['vuelo_id' => $d['vuelo_id'], 'numero' => $d['numero']])->exists()) {
            return back()->withInput()->with('error', 'Ya existe una ULD con ese número en el vuelo.');
        }
        $uld = Uld::create($d + ['estado_id' => Estado::idDe('uld', 'abierta')]);

        return redirect()->route('aereo.ulds.show', $uld->id)->with('ok', 'ULD creada.');
    }

    /** Ficha: datos, guias cargadas con totales y peso restante, y las guias del vuelo que aun se pueden cargar. */
    public function show(int $id): View
    {
        $uld = Uld::with(['vuelo.aerolinea', 'tipo', 'estado'])->findOrFail($id);
        $cargadas = $uld->cargas()->with('guia.booking.cliente')->get();
        $disponibles = Guia::with('booking.cliente')->whereHas('booking', fn ($b) => $b->withoutGlobalScopes()->where('vuelo_id', $uld->vuelo_id))
            ->whereDoesntHave('estado', fn ($e) => $e->where('codigo', 'cancelada'))->whereNotIn('id', $cargadas->pluck('guia_id'))->orderBy('awb_normalizado')->limit(200)->get();

        return view('aereo.ulds.show', ['uld' => $uld, 'cargadas' => $cargadas, 'disponibles' => $disponibles, 'pesoBruto' => $uld->pesoBrutoKg()]);
    }

    /** Carga una guia (piezas y kilos opcionales). */
    public function cargar(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['guia_id' => ['required', 'integer', 'exists:aereo_guias,id'], 'piezas' => ['nullable', 'integer', 'min:1'], 'peso_kg' => ['nullable', 'numeric', 'min:0']]);

        return $this->intentar(fn () => Uld::findOrFail($id)->cargar(Guia::findOrFail($d['guia_id']), $d['piezas'] ?? null, isset($d['peso_kg']) ? (float) $d['peso_kg'] : null), 'Guía cargada.');
    }

    /** Quita una guia cargada; el motivo es obligatorio. */
    public function quitar(Request $peticion, int $id, int $cargaId): RedirectResponse
    {
        $d = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']]);

        return $this->intentar(fn () => ($u = Uld::findOrFail($id))->quitar(UldGuia::where('uld_id', $u->id)->findOrFail($cargaId), $d['motivo']), 'Guía quitada de la ULD.');
    }

    /** Cierra la ULD (debe tener al menos una guia) o la reabre (con motivo). */
    public function accion(Request $peticion, int $id, string $accion): RedirectResponse
    {
        abort_unless(in_array($accion, ['cerrar', 'reabrir'], true), 404);
        $d = $peticion->validate(['motivo' => [$accion === 'reabrir' ? 'required' : 'nullable', 'string', 'min:5', 'max:255']]);

        return $this->intentar(function () use ($id, $accion, $d) {
            $uld = Uld::findOrFail($id);
            if ($accion === 'cerrar' && $uld->cargas()->count() === 0) {
                throw new OperacionNoPermitida('No se puede cerrar una ULD vacía.');
            }
            $uld->cambiarEstado($accion === 'cerrar' ? 'cerrada' : 'abierta', $d['motivo'] ?? 'Cierre de la ULD');
        }, $accion === 'cerrar' ? 'ULD cerrada.' : 'ULD reabierta.');
    }

    /** Ejecuta una operacion y devuelve a la pantalla con el aviso (o el error de negocio). */
    private function intentar(\Closure $operacion, string $ok): RedirectResponse
    {
        try {
            $operacion();
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', $ok);
    }
}
