<?php

namespace App\Modulos\Transporte\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Transporte\Modelos\Aviso;
use App\Modulos\Transporte\Modelos\CamionDia;
use App\Modulos\Transporte\Modelos\Llegada;
use App\Modulos\Transporte\Modelos\Proveedor;
use App\Modulos\Transporte\Servicios\PlanCamiones;
use App\Modulos\Transporte\Servicios\ServicioPrograma;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** PROGRAMA DE CAMIONES DEL DIA: pedir y cancelar camiones, enviar el pedido, registrar llegadas contra lo pedido y ver turnos y avisos. */
class ProgramaController extends Controller
{
    /** Pantalla del dia (por defecto hoy en Miami): camiones con su llegada y turno, avisos y lo ya enviado. */
    public function index(Request $peticion, ServicioPrograma $programa): View
    {
        $dia = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $peticion->dia) ? $peticion->dia : ServicioPrograma::hoy();
        $p = $programa->parametros();
        $camiones = $programa->camionesDe($dia);
        $turnos = PlanCamiones::turnos($camiones, $programa->llegadasDe($dia), $p['jornada_h'], $p['tolerancia_min']);

        return view('transporte.programa.index', [
            'dia' => $dia, 'turnos' => $turnos, 'proveedores' => Proveedor::orderBy('nombre')->get(['id', 'nombre']),
            'avisos' => Aviso::whereDate('dia', $dia)->latest('id')->get(), 'envios' => \App\Modulos\Transporte\Modelos\ProgramaEnvio::whereDate('dia', $dia)->latest('id')->get(),
            'sinLigar' => Llegada::whereDate('dia', $dia)->whereNull('camion_dia_id')->whereHas('estado', fn ($e) => $e->where('codigo', 'registrada'))->count(),
            'equipos' => PlanCamiones::EQUIPOS, 'texto' => session('texto'),
        ]);
    }

    /** Pide un camion. */
    public function agregar(Request $peticion, ServicioPrograma $programa): RedirectResponse
    {
        $d = $peticion->validate(['dia' => ['required', 'date'], 'hora' => ['required', 'date_format:H:i'], 'equipo' => ['required', 'in:bup,loose,flat'], 'proveedor_id' => ['required', 'exists:trp_proveedores,id'], 'nota' => ['nullable', 'max:120']]);
        $programa->agregar($d['dia'], $d['hora'], $d['equipo'], (int) $d['proveedor_id'], $d['nota'] ?? null);

        return back()->with('ok', 'Camión pedido.');
    }

    /** Cancela un camion pedido (motivo obligatorio). */
    public function cancelar(Request $peticion, int $id, ServicioPrograma $programa): RedirectResponse
    {
        $programa->cancelar(CamionDia::findOrFail($id), $peticion->validate(['motivo' => ['required', 'min:5', 'max:160']])['motivo']);

        return back()->with('ok', 'Camión cancelado.');
    }

    /** Registra el envio y deja a la vista el texto para copiar al proveedor. */
    public function enviar(Request $peticion, ServicioPrograma $programa): RedirectResponse
    {
        $d = $peticion->validate(['dia' => ['required', 'date'], 'motivo' => ['nullable', 'max:160']]);
        $r = $programa->enviar($d['dia'], $d['motivo'] ?? null, $peticion->user()->nombre ?? 'MCL');

        return back()->with('ok', "Envío registrado ({$r['camiones']} camiones). Copia el texto para el proveedor.")->with('texto', $r['texto']);
    }

    /** Registra la llegada de un camion pedido (queda vinculada a ese camion). */
    public function llegada(Request $peticion, int $id): RedirectResponse
    {
        $c = CamionDia::findOrFail($id);
        $d = $peticion->validate(['hora' => ['nullable', 'date_format:H:i'], 'chofer_nombre' => ['nullable', 'max:80']]);
        Llegada::create(['dia' => $c->dia, 'hora' => $d['hora'] ?? now()->setTimezone(ServicioPrograma::ZONA)->format('H:i'), 'proveedor_id' => $c->proveedor_id, 'equipo' => $c->equipo, 'chofer_nombre' => $d['chofer_nombre'] ?? null,
            'camion_dia_id' => $c->id, 'origen' => 'manual', 'atendida_en' => now(), 'estado_id' => Estado::idDe('trp_llegada', 'registrada')]);

        return back()->with('ok', 'Llegada registrada.');
    }
}
