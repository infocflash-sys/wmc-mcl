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
    /**
     * Arma el tablero: indicadores, distribucion de guias por estado (los porcentajes suman 100),
     * bultos de los ultimos 7 dias, proximos vuelos y alertas. Los datos ya vienen filtrados por
     * cliente si el usuario es externo.
     */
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
                'guiasTotal' => 0, 'guiasPorEstado' => [], 'bultosSemana' => [],
                // Alertas: lo que en la plataforma de referencia quedaba sin tablero.
                'cortesVencidos' => Vuelo::with(['aerolinea', 'origen'])->whereNotNull('corte_documentos')->where('corte_documentos', '<', now())
                    ->whereIn('estado_id', array_merge($operativos, [Estado::idDe('vuelo', 'borrador')]))->orderBy('corte_documentos')->limit(5)->get(),
                'recepcionesForzadas' => Recepcion::with('guia')->conEstado('forzada')->orderByDesc('id')->limit(5)->get(),
            ];
        }

        if ($datos['aereo']) {
            // Distribucion de guias por estado (sin las canceladas). La base de los porcentajes es el total mostrado, y el
            // ultimo segmento absorbe el redondeo para que la suma cierre EXACTO en 100 %.
            $estados = ['pendiente' => 'Pendiente de recepción', 'recibida_parcial' => 'Recibida parcial', 'recibida' => 'Recibida', 'armada' => 'Armada', 'despachada' => 'Despachada'];
            $conteo = Guia::query()->selectRaw('estado_id, count(*) as n')->groupBy('estado_id')->pluck('n', 'estado_id');
            $total = 0;
            $filas = [];
            foreach ($estados as $codigo => $nombre) {
                $n = (int) ($conteo[Estado::idDe('guia', $codigo)] ?? 0);
                $total += $n;
                $filas[] = ['codigo' => $codigo, 'nombre' => $nombre, 'n' => $n, 'pct' => 0];
            }
            $acumulado = 0;
            foreach ($filas as $i => &$f) {
                $f['pct'] = $total > 0 ? ($i === array_key_last($filas) ? 100 - $acumulado : (int) round($f['n'] * 100 / $total)) : 0;
                $acumulado += $f['pct'];
            }
            unset($f);
            $datos['aereo']['guiasTotal'] = $total;
            $datos['aereo']['guiasPorEstado'] = $filas;

            // Bultos recibidos por dia, ultimos 7 dias (hoy incluido).
            $desde = now()->subDays(6)->startOfDay();
            $porDia = Bulto::conEstado('recibido')->where('created_at', '>=', $desde)->selectRaw('date(created_at) as d, count(*) as n')->groupBy('d')->pluck('n', 'd');
            for ($i = 6; $i >= 0; $i--) {
                $dia = now()->subDays($i);
                $datos['aereo']['bultosSemana'][] = ['dia' => $dia->locale('es')->isoFormat('dd D'), 'n' => (int) ($porDia[$dia->toDateString()] ?? 0)];
            }
        }

        return view('panel', $datos);
    }
}
