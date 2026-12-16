<?php

namespace App\Modulos\Almacen\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Almacen\Modelos\Despacho;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Maestros\Modelos\EmpresaTransporte;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Despachos en contenedor: lista, reserva con recibos disponibles, ficha, salida (gate out) y cancelacion con motivo. */
class DespachoController extends Controller
{
    /** Lista con buscador por booking o contenedor y filtro de estado; ademas los recibos disponibles para reservar. */
    public function index(Request $peticion): View
    {
        $q = Despacho::with(['empresa', 'estado'])->withCount('recibos')->orderByDesc('id');
        if ($peticion->filled('q')) {
            $q->where(fn ($w) => $w->where('booking_numero', 'like', '%' . $peticion->q . '%')->orWhere('contenedor_numero', 'like', '%' . $peticion->q . '%'));
        }
        $peticion->filled('estado') && $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));
        $disponibles = Recibo::withoutGlobalScopes()->with('cliente')->whereHas('estado', fn ($e) => $e->where('codigo', 'recibido'))->orderBy('numero')->limit(300)->get();

        return view('almacen.despachos.index', ['despachos' => $q->paginate(40)->withQueryString(), 'disponibles' => $disponibles]);
    }

    /** Reserva un despacho con los recibos elegidos. */
    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate([
            'booking_numero' => ['required', 'string', 'max:40', 'unique:alm_despachos,booking_numero'], 'contenedor_tamano' => ['nullable', 'in:20,40,40HC,LCL'], 'naviera' => ['nullable', 'string', 'max:60'],
            'empresa' => ['nullable', 'string', 'max:120'], 'programado_en' => ['nullable', 'date'], 'recibos' => ['required', 'array', 'min:1'], 'recibos.*' => ['integer'],
        ]);
        $ids = $d['recibos'];
        $datos = collect($d)->except(['recibos', 'empresa'])->all() + ['empresa_transporte_id' => EmpresaTransporte::buscarOCrear($d['empresa'] ?? null)?->id, 'drayage' => $peticion->boolean('drayage')];
        try {
            $desp = Despacho::reservar($datos, $ids);
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('almacen.despachos.show', $desp->id)->with('ok', "Despacho {$desp->booking_numero} reservado.");
    }

    /** Ficha con sus recibos. */
    public function show(int $id): View
    {
        $d = Despacho::with(['empresa', 'estado'])->findOrFail($id);

        return view('almacen.despachos.show', ['d' => $d, 'recibos' => $d->recibos()->with('recibo.cliente')->get()]);
    }

    /** Registra la salida (gate out) con contenedor y sello. */
    public function salida(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['contenedor_numero' => ['required', 'string', 'max:30'], 'sello_numero' => ['required', 'string', 'max:40']]);

        return $this->intentar(fn () => Despacho::findOrFail($id)->salir(strtoupper(trim($d['contenedor_numero'])), trim($d['sello_numero'])), 'Salida registrada: los recibos quedaron despachados.');
    }

    /** Cancela la reserva con motivo y libera los recibos. */
    public function cancelar(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']]);

        return $this->intentar(fn () => Despacho::findOrFail($id)->cancelar($d['motivo']), 'Reserva cancelada: los recibos volvieron a estar disponibles.');
    }

    /** Ejecuta y devuelve con aviso u error de negocio. */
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
