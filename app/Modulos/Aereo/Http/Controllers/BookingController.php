<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas del booking: listado, alta (sobre un vuelo), ficha con sus guias y acciones de estado. */
class BookingController extends ControladorAereo
{
    protected function encontrar(int $id): Model
    {
        return Booking::findOrFail($id);
    }

    protected function rutaFicha(Model $modelo): string
    {
        return route('aereo.bookings.show', $modelo->id);
    }

    public function index(Request $peticion): View
    {
        $f = $peticion->validate([
            'q' => ['nullable', 'string', 'max:60'], 'estado' => ['nullable', 'string', 'max:30'],
            'cliente_id' => ['nullable', 'integer'], 'vuelo_id' => ['nullable', 'integer'],
        ]);

        $consulta = Booking::with(['vuelo.aerolinea', 'vuelo.origen', 'vuelo.destino', 'cliente', 'tipo', 'estado'])->withCount('guias')->orderByDesc('id');
        if (! empty($f['q'])) {
            $consulta->where(fn ($q) => $q->where('referencia', 'like', '%' . $f['q'] . '%')
                ->orWhereHas('guias', fn ($g) => $g->where('awb_normalizado', 'like', '%' . preg_replace('/\D/', '', $f['q']) . '%')));
        }
        foreach (['cliente_id', 'vuelo_id'] as $campo) {
            if (! empty($f[$campo])) {
                $consulta->where($campo, $f[$campo]);
            }
        }
        if (! empty($f['estado'])) {
            $consulta->conEstado($f['estado']);
        }

        return view('aereo.bookings.index', [
            'bookings' => $consulta->paginate(25)->withQueryString(),
            'filtros' => $f,
            'estados' => $this->estadosDe('booking'),
            'clientes' => Cliente::orderBy('nombre')->get(),
        ]);
    }

    public function create(Request $peticion): View
    {
        return view('aereo.bookings.formulario', ['booking' => new Booking(['vuelo_id' => $peticion->integer('vuelo') ?: null]), ...$this->listas()]);
    }

    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate([
            'vuelo_id' => ['required', 'exists:aereo_vuelos,id'],
            'cliente_id' => ['required', 'exists:clientes,id'],
            'tipo_booking_id' => ['required', 'exists:aereo_tipos_booking,id'],
            'referencia' => ['nullable', 'string', 'max:60'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $booking = new Booking($d);
            $booking->estado_id = Estado::idDe('booking', 'solicitado');
            $booking->save();
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('aereo.bookings.show', $booking->id)->with('ok', 'Booking creado. Agregue sus guías.');
    }

    public function show(int $id): View
    {
        $booking = Booking::with(['vuelo.aerolinea', 'vuelo.origen', 'vuelo.destino', 'cliente', 'tipo', 'estado'])->findOrFail($id);

        return view('aereo.bookings.show', [
            'booking' => $booking,
            'guias' => $booking->guias()->with('estado')->orderBy('id')->get(),
            'historial' => $booking->historialEstados()->with(['estadoNuevo', 'estadoAnterior'])->get(),
        ]);
    }

    public function edit(int $id): View
    {
        $booking = Booking::findOrFail($id);
        abort_unless($booking->admiteGuias(), 403, 'Un booking cancelado o despachado no se edita.');

        return view('aereo.bookings.formulario', ['booking' => $booking, ...$this->listas()]);
    }

    /** Solo se editan la referencia y las observaciones: vuelo, cliente y tipo definen la identidad comercial del booking. */
    public function update(Request $peticion, int $id): RedirectResponse
    {
        $booking = Booking::findOrFail($id);
        abort_unless($booking->admiteGuias(), 403, 'Un booking cancelado o despachado no se edita.');
        $booking->fill($peticion->validate([
            'referencia' => ['nullable', 'string', 'max:60'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ]))->save();

        return redirect()->route('aereo.bookings.show', $booking->id)->with('ok', 'Booking actualizado.');
    }

    /**
     * Datos para los selectores del formulario: clientes activos, vuelos que admiten bookings y tipos
     * de booking activos.
     */
    private function listas(): array
    {
        return [
            'vuelos' => Vuelo::with(['aerolinea', 'origen', 'destino'])->whereIn('estado_id', [
                Estado::idDe('vuelo', 'borrador'), Estado::idDe('vuelo', 'abierto'), Estado::idDe('vuelo', 'en_proceso'), Estado::idDe('vuelo', 'reabierto'),
            ])->orderBy('salida_programada')->get(),
            'clientes' => Cliente::conEstado('activo')->orderBy('nombre')->get(),
            'tipos' => TipoBooking::conEstado('activo')->orderBy('nombre')->get(),
        ];
    }
}
