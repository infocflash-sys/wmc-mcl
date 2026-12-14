<?php

namespace App\Nucleo\Http;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Bulto;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Recepcion;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Panel de inicio: tablero del modulo aereo (solo si el usuario puede ver vuelos).
 * Muestra lo que requiere atencion: cortes vencidos, guias sin despachar, recepciones forzadas.
 */
class PanelController extends Controller
{
    public function __invoke(Request $peticion): View
    {
        $datos = ['aereo' => null];

        if ($peticion->user()->tienePermiso('aereo.vuelos.ver')) {
            $operativos = [Estado::idDe('vuelo', 'abierto'), Estado::idDe('vuelo', 'en_proceso'), Estado::idDe('vuelo', 'reabierto')];
            $guiaActiva = fn ($q) => $q->whereNotIn('estado_id', [Estado::idDe('guia', 'despachada'), Estado::idDe('guia', 'cancelada')]);

            $datos['aereo'] = [
                'vuelosOperativos' => Vuelo::whereIn('estado_id', $operativos)->count(),
                'guiasPendientes' => $guiaActiva(Guia::query())->count(),
                'guiasPorRecibir' => Guia::conEstado('pendiente')->count(),
                'recepcionesEnCurso' => Recepcion::whereIn('estado_id', [Estado::idDe('recepcion', 'pendiente_fisica'), Estado::idDe('recepcion', 'en_fisica')])->count(),
                'bultosHoy' => Bulto::conEstado('recibido')->where('created_at', '>=', now()->startOfDay())->count(),
                'bookingsAbiertos' => Booking::whereIn('estado_id', [Estado::idDe('booking', 'solicitado'), Estado::idDe('booking', 'documentado'), Estado::idDe('booking', 'en_proceso')])->count(),
                'proximos' => Vuelo::with(['aerolinea', 'origen', 'destino', 'estado'])->withCount('bookings')
                    ->whereIn('estado_id', array_merge($operativos, [Estado::idDe('vuelo', 'borrador')]))->orderBy('salida_programada')->limit(8)->get(),
                // Alertas: lo que en la plataforma de referencia quedaba sin tablero.
                'cortesVencidos' => Vuelo::with(['aerolinea', 'origen'])->whereNotNull('corte_documentos')->where('corte_documentos', '<', now())
                    ->whereIn('estado_id', array_merge($operativos, [Estado::idDe('vuelo', 'borrador')]))->orderBy('corte_documentos')->limit(5)->get(),
                'recepcionesForzadas' => Recepcion::with('guia')->conEstado('forzada')->orderByDesc('id')->limit(5)->get(),
            ];
        }

        return view('panel', $datos);
    }
}
