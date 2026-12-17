<?php

namespace App\Modulos\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Portal\Servicios\ServicioCargaCliente;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * PORTAL DE CLIENTES: pantallas "Mi carga". El cliente crea sus bookings y carga sus guias (de a una o en lote pegado)
 * dentro de su cuenta. Solo ve y toca lo propio (filtro global por cliente); no hay edicion ni borrado.
 */
class PortalCargaController extends Controller
{
    /** Pantalla principal: nuevo booking y la lista de los bookings propios que todavia admiten guias. */
    public function index(Request $peticion): View
    {
        $abiertos = Booking::with(['vuelo.aerolinea', 'estado'])->withCount('guias')->orderByDesc('id')->limit(100)->get()->filter(fn (Booking $b) => $b->admiteGuias());

        return view('portal.carga', [
            'vuelos' => ServicioCargaCliente::vuelosDisponibles(), 'tipos' => TipoBooking::conEstado('activo')->orderBy('nombre')->get(), 'abiertos' => $abiertos,
        ]);
    }

    /** Crea un booking del cliente conectado (el cliente nunca viene del formulario). */
    public function crearBooking(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate([
            'vuelo_id' => ['required', 'integer'], 'tipo_booking_id' => ['required', 'integer'],
            'referencia' => ['nullable', 'string', 'max:60'], 'observaciones' => ['nullable', 'string', 'max:2000'],
        ]);
        try {
            $booking = ServicioCargaCliente::crearBooking((int) $peticion->user()->cliente_id, $d);
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('portal.booking', $booking->id)->with('ok', 'Booking creado. Cargue sus guías.');
    }

    /** Detalle de un booking propio con sus guias y los formularios de carga individual y masiva. */
    public function booking(int $id): View
    {
        $booking = Booking::with(['vuelo.aerolinea', 'vuelo.origen', 'vuelo.destino', 'tipo', 'estado'])->findOrFail($id);

        return view('portal.booking', ['booking' => $booking, 'guias' => $booking->guias()->with('estado')->orderBy('id')->get()]);
    }

    /** Carga una guia individual en un booking propio. */
    public function guia(Request $peticion, int $id): RedirectResponse
    {
        $booking = Booking::with('vuelo.aerolinea')->findOrFail($id);
        abort_unless($booking->admiteGuias(), 403, 'Este booking no admite nuevas guías.');
        try {
            ServicioCargaCliente::crearGuia($booking, $peticion->all());
            $booking->sincronizarEstadoPorGuias();
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return back()->with('ok', 'Guía cargada.');
    }

    /** Carga masiva pegada: todo o nada, con el detalle de las lineas que fallaron. */
    public function masivo(Request $peticion, int $id): RedirectResponse
    {
        $booking = Booking::with('vuelo.aerolinea')->findOrFail($id);
        abort_unless($booking->admiteGuias(), 403, 'Este booking no admite nuevas guías.');
        $datos = $peticion->validate(['lineas' => ['required', 'string', 'max:100000']]);
        [$creadas, $errores] = ServicioCargaCliente::cargaMasiva($booking, $datos['lineas']);
        if ($errores) {
            return back()->withInput()->with('errores_masivo', $errores);
        }

        return back()->with('ok', "Se cargaron {$creadas} guías.");
    }
}
