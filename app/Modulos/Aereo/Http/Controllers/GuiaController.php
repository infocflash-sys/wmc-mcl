<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Reglas\ReglaAwb;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Pantallas de la guia (AWB): listado, alta dentro de un booking, ficha con recepciones, aprobacion de peso cobrable. */
class GuiaController extends ControladorAereo
{
    protected function encontrar(int $id): Model
    {
        return Guia::findOrFail($id);
    }

    protected function rutaFicha(Model $modelo): string
    {
        return route('aereo.guias.show', $modelo->id);
    }

    public function index(Request $peticion): View
    {
        $f = $peticion->validate([
            'q' => ['nullable', 'string', 'max:20'], 'estado' => ['nullable', 'string', 'max:30'], 'vuelo_id' => ['nullable', 'integer'],
        ]);

        $consulta = Guia::with(['booking.vuelo.aerolinea', 'booking.cliente', 'estado'])->orderByDesc('id');
        if (! empty($f['q'])) {
            $consulta->where('awb_normalizado', 'like', '%' . preg_replace('/\D/', '', $f['q']) . '%');
        }
        if (! empty($f['estado'])) {
            $consulta->conEstado($f['estado']);
        }
        if (! empty($f['vuelo_id'])) {
            $consulta->whereHas('booking', fn ($q) => $q->where('vuelo_id', $f['vuelo_id']));
        }

        return view('aereo.guias.index', ['guias' => $consulta->paginate(30)->withQueryString(), 'filtros' => $f, 'estados' => $this->estadosDe('guia')]);
    }

    public function create(Request $peticion): View
    {
        $booking = Booking::with(['vuelo.aerolinea', 'cliente'])->findOrFail($peticion->integer('booking'));
        abort_unless($booking->admiteGuias(), 403, 'Este booking no admite nuevas guías.');

        return view('aereo.guias.formulario', ['guia' => new Guia(['booking_id' => $booking->id]), 'booking' => $booking]);
    }

    public function store(Request $peticion): RedirectResponse
    {
        $booking = Booking::with('vuelo.aerolinea')->findOrFail($peticion->integer('booking_id'));
        $datos = $this->validar($peticion, $booking);

        try {
            $guia = new Guia($datos + ['booking_id' => $booking->id]);
            $guia->estado_id = Estado::idDe('guia', 'pendiente');
            $guia->save();
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->withErrors(['peso_cobrable_kg' => $e->getMessage()]);
        }

        // El booking pasa a tener una guia pendiente: recalcula (por ejemplo, vuelve de 'despachado' si correspondiera).
        $booking->sincronizarEstadoPorGuias();

        return redirect()->route('aereo.guias.show', $guia->id)->with('ok', 'Guía creada.');
    }

    public function show(int $id): View
    {
        $guia = Guia::with(['booking.vuelo.aerolinea', 'booking.vuelo.origen', 'booking.vuelo.destino', 'booking.cliente', 'booking.tipo', 'estado'])->findOrFail($id);

        return view('aereo.guias.show', [
            'guia' => $guia,
            'vuelosDestino' => \App\Modulos\Aereo\Modelos\Vuelo::whereIn('estado_id', array_map(fn ($c) => Estado::idDe('vuelo', $c), ['borrador', 'abierto', 'en_proceso', 'reabierto']))->where('id', '!=', $guia->booking->vuelo_id)->orderBy('salida_programada')->get(),
            'recepciones' => $guia->recepciones()->with(['tipoCarga', 'estado'])->withCount('bultos')->orderBy('id')->get(),
            'recibidas' => $guia->piezasRecibidas(),
            'historial' => $guia->historialEstados()->with(['estadoNuevo', 'estadoAnterior'])->get(),
        ]);
    }

    public function edit(int $id): View
    {
        $guia = Guia::with('booking.vuelo.aerolinea')->findOrFail($id);
        abort_unless($this->editable($guia), 403, 'Una guía despachada o cancelada no se edita.');

        return view('aereo.guias.formulario', ['guia' => $guia, 'booking' => $guia->booking]);
    }

    public function update(Request $peticion, int $id): RedirectResponse
    {
        $guia = Guia::with('booking.vuelo.aerolinea')->findOrFail($id);
        abort_unless($this->editable($guia), 403, 'Una guía despachada o cancelada no se edita.');
        $datos = $this->validar($peticion, $guia->booking, $guia);

        // No se pueden declarar menos piezas que las ya recibidas.
        $recibidas = $guia->piezasRecibidas();
        if ($datos['piezas_declaradas'] < $recibidas) {
            return back()->withInput()->withErrors(['piezas_declaradas' => "Ya hay {$recibidas} piezas recibidas: anule bultos antes de declarar menos."]);
        }

        try {
            $guia->fill($datos)->save();
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->withErrors(['peso_cobrable_kg' => $e->getMessage()]);
        }
        $guia->sincronizarRecepcion();   // cambiar las piezas declaradas puede completar o reabrir la recepcion

        return redirect()->route('aereo.guias.show', $guia->id)->with('ok', 'Guía actualizada.');
    }

    /**
     * Aprueba un peso cobrable muy superior al bruto (queda auditado). Es un permiso aparte porque es
     * justamente el control que evita los pesos absurdos de la plataforma de referencia.
     */
    public function aprobarCobrable(Request $peticion, int $id): RedirectResponse
    {
        $peticion->validate(['motivo' => ['required', 'string', 'max:255']]);
        $guia = Guia::findOrFail($id);
        abort_unless($this->editable($guia), 403);

        $guia->conMotivoAuditoria($peticion->input('motivo'));
        $guia->peso_cobrable_aprobado = true;
        $guia->save();

        return redirect()->route('aereo.guias.show', $guia->id)->with('ok', 'Peso cobrable aprobado.');
    }

    private function editable(Guia $guia): bool
    {
        return ! $guia->estaEn('despachada') && ! $guia->estaEn('cancelada');
    }

    /** Validacion comun de alta y edicion (el AWB se valida contra la aerolinea del vuelo). */
    private function validar(Request $peticion, Booking $booking, ?Guia $guia = null): array
    {
        $prefijo = $booking->vuelo->aerolinea->prefijo_awb ?: null;

        $d = $peticion->validate([
            'awb_normalizado' => ['required', 'string', new ReglaAwb($prefijo)],
            'awb_origen_normalizado' => ['nullable', 'string', new ReglaAwb()],
            'piezas_declaradas' => ['required', 'integer', 'min:1', 'max:100000'],
            'peso_bruto_kg' => ['required', 'numeric', 'min:0.001', 'max:999999'],
            'peso_cobrable_kg' => ['required', 'numeric', 'min:0.001', 'max:999999'],
            'tiene_mercancia_peligrosa' => ['nullable', 'boolean'],
            'tiene_baterias_litio' => ['nullable', 'boolean'],
        ]);

        $awb = preg_replace('/\D/', '', $d['awb_normalizado']);
        $repetida = Guia::where('booking_id', $booking->id)->where('awb_normalizado', $awb)
            ->when($guia, fn ($q) => $q->where('id', '!=', $guia->id))->exists();
        if ($repetida) {
            abort(back()->withInput()->withErrors(['awb_normalizado' => 'Esa guía ya está cargada en este booking.']));
        }

        $d['awb_normalizado'] = $awb;
        $d['awb_origen_normalizado'] = ! empty($d['awb_origen_normalizado']) ? preg_replace('/\D/', '', $d['awb_origen_normalizado']) : null;
        $d['tiene_mercancia_peligrosa'] = (bool) ($d['tiene_mercancia_peligrosa'] ?? false);
        $d['tiene_baterias_litio'] = (bool) ($d['tiene_baterias_litio'] ?? false);

        return $d;
    }
}
