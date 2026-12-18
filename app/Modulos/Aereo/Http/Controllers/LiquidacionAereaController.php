<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\CobroAereo;
use App\Modulos\Aereo\Modelos\LiquidacionAerea;
use App\Modulos\Aereo\Servicios\ServicioLiquidacionAerea;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** LIQUIDACIONES AEREAS: lista, armado por cliente y vuelo, ficha y acciones (emitir, cobrar, nota de credito, anular con motivo). Reglas en el servicio. */
class LiquidacionAereaController extends Controller
{
    /** Lista con filtros de numero, cliente y estado. */
    public function index(Request $peticion): View
    {
        $q = LiquidacionAerea::with(['cliente', 'estado'])->orderByDesc('id');
        $peticion->filled('q') && $q->where('numero', 'like', '%' . trim($peticion->q) . '%');
        $peticion->filled('cliente') && $q->whereHas('cliente', fn ($c) => $c->where('nombre', 'like', '%' . trim($peticion->cliente) . '%'));
        $peticion->filled('estado') && $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));

        return view('aereo.liquidaciones.index', ['liquidaciones' => $q->paginate(40)->withQueryString()]);
    }

    /** Arma el borrador de un cliente en un vuelo. */
    public function generar(Request $peticion, ServicioLiquidacionAerea $s): RedirectResponse
    {
        $d = $peticion->validate(['cliente_id' => ['required', 'exists:clientes,id'], 'vuelo_id' => ['required', 'exists:aereo_vuelos,id'], 'impuesto' => ['nullable', 'numeric'], 'ajuste_monto' => ['nullable', 'numeric'],
            'ajuste_nota' => ['nullable', 'string', 'max:255'], 'fecha_comercial' => ['nullable', 'date', new \App\Nucleo\Reglas\FechaPlausible()], 'plazo_dias' => ['nullable', 'integer', 'between:0,180']]);
        try {
            $liq = $s->generar((int) $d['cliente_id'], (int) $d['vuelo_id'], $d);
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('aereo.liquidaciones.show', $liq->id)->with('ok', 'Borrador armado con ' . $liq->cargos()->count() . ' cargos.');
    }

    /** Ficha con cargos, cobros, notas de credito y saldo. */
    public function show(int $id, ServicioLiquidacionAerea $s): View
    {
        $liq = LiquidacionAerea::with(['cliente', 'estado', 'vuelo', 'reemplazaA', 'reemplazos', 'cargos.concepto', 'cargos.estado', 'cobros.estado', 'notasCredito.estado'])->findOrFail($id);

        return view('aereo.liquidaciones.show', ['liq' => $liq, 'saldo' => $s->saldo($liq)]);
    }

    /** Emitir, anular, cobrar o emitir nota de credito segun la accion. */
    public function accion(Request $peticion, int $id, string $accion, ServicioLiquidacionAerea $s): RedirectResponse
    {
        $liq = LiquidacionAerea::findOrFail($id);
        $permiso = ['emitir' => 'aprobar', 'anular' => 'anular', 'cobrar' => 'cobrar', 'nota' => 'notas'][$accion] ?? abort(404);
        abort_unless($peticion->user()->tienePermiso('aereo.liquidaciones.' . $permiso), 403);
        try {
            match ($accion) {
                'emitir' => $s->emitir($liq),
                'anular' => $s->anular($liq, ...array_values($peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255'], 'destino' => ['required', 'in:pendiente,descartar']]))),
                'cobrar' => $this->cobrar($peticion, $liq, $s),
                'nota' => $this->nota($peticion, $liq, $s),
            };
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Hecho.');
    }

    /** Registra el cobro con los datos del formulario. */
    private function cobrar(Request $peticion, LiquidacionAerea $liq, ServicioLiquidacionAerea $s): void
    {
        $d = $peticion->validate(['monto' => ['required', 'numeric'], 'medio' => ['required', 'in:transferencia,cheque,efectivo,otro'], 'referencia' => ['nullable', 'string', 'max:80'], 'fecha' => ['nullable', 'date']]);
        $s->cobrar($liq, (float) $d['monto'], $d['medio'], $d['referencia'] ?? null, $d['fecha'] ?? null);
    }

    /** Emite la nota de credito con los datos del formulario. */
    private function nota(Request $peticion, LiquidacionAerea $liq, ServicioLiquidacionAerea $s): void
    {
        $d = $peticion->validate(['monto' => ['required', 'numeric'], 'motivo' => ['required', 'string', 'min:5', 'max:500'], 'tipo' => ['nullable', 'string', 'max:30']]);
        $s->notaCredito($liq, (float) $d['monto'], $d['motivo'], $d['tipo'] ?? null);
    }

    /** Anula un cobro (con motivo). */
    public function anularCobro(Request $peticion, int $id): RedirectResponse
    {
        $motivo = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']])['motivo'];
        app(ServicioLiquidacionAerea::class)->anularCobro(CobroAereo::findOrFail($id), $motivo);

        return back()->with('ok', 'Cobro anulado.');
    }
}
