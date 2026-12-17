<?php

namespace App\Modulos\Avianca\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Avianca\Modelos\Liquidacion;
use App\Modulos\Avianca\Servicios\ServicioLiquidacion;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * LIQUIDACIONES DE HANDLING: lista, generacion del borrador por periodo, ficha con sus lineas, correcciones del borrador (excluir una
 * linea, agregar un cargo) y paso de estado (revisar, emitir, reabrir, anular). Reglas de calculo en `ServicioLiquidacion`.
 */
class LiquidacionController extends Controller
{
    /** Lista con filtros de numero/cliente, estado y periodo. */
    public function index(Request $peticion): View
    {
        $q = Liquidacion::with(['cliente', 'estado'])->orderByDesc('periodo_fin')->orderByDesc('id');
        $peticion->filled('q') && $q->where('numero', 'like', '%' . trim($peticion->q) . '%');
        $peticion->filled('estado') && $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));
        $peticion->filled('origen') && $q->where('origen_tipo', $peticion->origen);

        return view('avianca.liquidaciones.index', ['liquidaciones' => $q->paginate(30)->withQueryString(), 'clientes' => Cliente::orderBy('nombre')->get(['id', 'nombre']),
            'total' => (clone $q)->reorder()->whereHas('estado', fn ($e) => $e->where('codigo', 'emitida'))->sum('total')]);
    }

    /** Genera el borrador del periodo para el cliente. */
    public function generar(Request $peticion, ServicioLiquidacion $servicio): RedirectResponse
    {
        $d = $peticion->validate(['cliente_id' => ['required', 'exists:clientes,id'], 'inicio' => ['required', 'date'], 'fin' => ['required', 'date', 'after_or_equal:inicio']]);
        try {
            $liq = $servicio->generar((int) $d['cliente_id'], Carbon::parse($d['inicio']), Carbon::parse($d['fin']));
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('avianca.liquidaciones.show', $liq->id)->with('ok', 'Borrador generado: ' . $liq->numero);
    }

    /** Ficha con vuelos, lineas y cargos. */
    public function show(int $id): View
    {
        $liq = Liquidacion::with(['cliente', 'estado', 'vuelos', 'lineas.estado', 'cargos.estado'])->findOrFail($id);

        return view('avianca.liquidaciones.show', ['liq' => $liq]);
    }

    /** Excluye una linea del borrador (con motivo). */
    public function excluir(Request $peticion, int $id, int $linea, ServicioLiquidacion $servicio): RedirectResponse
    {
        $motivo = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']])['motivo'];

        return $this->intentar(fn () => $servicio->excluirLinea(Liquidacion::findOrFail($id), $linea, $motivo), 'Línea excluida.');
    }

    /** Agrega un cargo manual al borrador. */
    public function cargo(Request $peticion, int $id, ServicioLiquidacion $servicio): RedirectResponse
    {
        $d = $peticion->validate(['descripcion' => ['required', 'max:200'], 'cantidad' => ['required', 'numeric', 'gt:0'], 'tarifa' => ['required', 'numeric', 'gte:0']]);

        return $this->intentar(fn () => $servicio->agregarCargo(Liquidacion::findOrFail($id), $d['descripcion'], (float) $d['cantidad'], (float) $d['tarifa']), 'Cargo agregado.');
    }

    /** Cambia de estado: revisar, emitir (permiso de aprobar), reabrir y anular (con motivo). */
    public function estado(Request $peticion, int $id, string $accion, ServicioLiquidacion $servicio): RedirectResponse
    {
        $destino = ['revisar' => 'revisada', 'emitir' => 'emitida', 'reabrir' => 'borrador', 'anular' => 'anulada'][$accion] ?? abort(404);
        abort_if($accion === 'anular' && ! $peticion->user()->tienePermiso('avianca.liquidaciones.anular'), 403);
        $motivo = in_array($accion, ['reabrir', 'anular'], true) ? $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']])['motivo'] : null;

        return $this->intentar(fn () => $servicio->cambiarEstado(Liquidacion::findOrFail($id), $destino, $motivo), 'Liquidación ' . $destino . '.');
    }

    /** Ejecuta una accion y vuelve con su mensaje; las reglas de negocio vuelven como aviso, no como error de servidor. */
    private function intentar(callable $accion, string $ok): RedirectResponse
    {
        try {
            $accion();
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', $ok);
    }
}
