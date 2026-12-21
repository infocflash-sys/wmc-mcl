<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Modelos\TareaIntegracion;
use App\Modulos\Aereo\Modelos\CorreoScreening;
use App\Modulos\Aereo\Modelos\LineaScreening;
use App\Modulos\Aereo\Servicios\Screening\ProcesadorCorreos;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Correos de certificado de screening: bandeja, carga manual (pegar el correo), ficha con sus lineas y cola de resolucion manual
 * (aplicar a un booking elegido, reintentar o descartar, siempre con motivo).
 */
class ScreeningCorreoController extends Controller
{
    /** Bandeja: correos recientes con su estado y cuantas lineas esperan resolucion; filtro "solo pendientes". */
    public function index(Request $peticion): View
    {
        $consulta = CorreoScreening::with('estado')->withCount(['lineas as abiertas' => fn ($l) => $l->whereHas('estado', fn ($e) => $e->whereIn('codigo', LineaScreening::ABIERTAS))])->latest('id');
        $peticion->boolean('pendientes') && $consulta->whereHas('estado', fn ($e) => $e->whereIn('codigo', ['con_pendientes', 'sin_awb']));

        return view('aereo.screening_correos.index', ['correos' => $consulta->paginate(30)->withQueryString(), 'soloPendientes' => $peticion->boolean('pendientes')]);
    }

    /** Formulario para pegar un correo (mientras no haya buzon conectado). */
    public function create(): View
    {
        return view('aereo.screening_correos.create');
    }

    /** Guarda y procesa el correo pegado; el id de mensaje se arma con asunto+fecha si no se informa (evita cargarlo dos veces). */
    public function store(Request $peticion, ProcesadorCorreos $procesador): RedirectResponse
    {
        $d = $peticion->validate(['asunto' => ['required', 'string', 'max:255'], 'cuerpo' => ['required', 'string', 'max:200000'], 'mensaje_id' => ['nullable', 'string', 'max:150']]);
        $id = ($d['mensaje_id'] ?? null) ?: 'manual-' . sha1($d['asunto'] . $d['cuerpo']);
        $correo = $procesador->recibir($id, $d['asunto'], $d['cuerpo'], 'carga manual');

        return redirect()->route('aereo.screening_correos.show', $correo->id)->with('ok', 'Correo procesado.');
    }

    /** Ficha: datos del correo y sus lineas con el resultado de cada una. */
    public function show(int $id): View
    {
        $correo = CorreoScreening::with(['estado', 'lineas.estado', 'lineas.booking'])->findOrFail($id);

        return view('aereo.screening_correos.show', ['correo' => $correo]);
    }

    /** Reintenta el cruce automatico de una linea pendiente. */
    public function reintentar(int $id, ProcesadorCorreos $procesador): RedirectResponse
    {
        $linea = LineaScreening::findOrFail($id);
        $ok = $procesador->reintentar($linea);

        return redirect()->route('aereo.screening_correos.show', $linea->correo_id)->with($ok ? 'ok' : 'error', $ok ? 'Línea aplicada.' : 'Sigue sin poder aplicarse.');
    }

    /** Resuelve a mano: aplica la linea al booking indicado. */
    public function resolver(Request $peticion, int $id, ProcesadorCorreos $procesador): RedirectResponse
    {
        $d = $peticion->validate(['booking_id' => ['required', 'integer', 'exists:aereo_bookings,id'], 'motivo' => ['required', 'string', 'max:200']]);
        $linea = LineaScreening::findOrFail($id);

        return $this->intentar($linea, fn () => $procesador->resolverManual($linea, $d['booking_id'], $d['motivo']), 'Línea aplicada al booking #' . $d['booking_id'] . '.');
    }

    /** Descarta una linea pendiente con motivo. */
    public function descartar(Request $peticion, int $id, ProcesadorCorreos $procesador): RedirectResponse
    {
        $d = $peticion->validate(['motivo' => ['required', 'string', 'max:200']]);
        $linea = LineaScreening::findOrFail($id);

        return $this->intentar($linea, fn () => $procesador->descartar($linea, $d['motivo']), 'Línea descartada.');
    }

    /** Descarta un correo sin AWB (no era un certificado) y cierra su tarea de la cola. */
    public function descartarCorreo(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['motivo' => ['required', 'string', 'max:200']]);
        $correo = CorreoScreening::findOrFail($id);
        try {
            $correo->cambiarEstado('descartado', $d['motivo']);
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }
        $tarea = TareaIntegracion::where('integracion', 'screening')->where('referencia', 'correo:' . $correo->mensaje_id)->first();
        $tarea && ! $tarea->estaEn('resuelta') && ! $tarea->estaEn('descartada') && $tarea->cambiarEstado('descartada', $d['motivo']);

        return redirect()->route('aereo.screening_correos.show', $correo->id)->with('ok', 'Correo descartado.');
    }

    /** Ejecuta una accion sobre la linea y vuelve a la ficha del correo, traduciendo el rechazo a mensaje. */
    private function intentar(LineaScreening $linea, callable $accion, string $ok): RedirectResponse
    {
        try {
            $accion();
        } catch (OperacionNoPermitida $e) {
            return redirect()->route('aereo.screening_correos.show', $linea->correo_id)->with('error', $e->getMessage());
        }

        return redirect()->route('aereo.screening_correos.show', $linea->correo_id)->with('ok', $ok);
    }
}
