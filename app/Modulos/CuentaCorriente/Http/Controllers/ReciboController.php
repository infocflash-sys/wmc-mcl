<?php

namespace App\Modulos\CuentaCorriente\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\CuentaCorriente\Modelos\Recibo;
use App\Modulos\CuentaCorriente\Servicios\LibroCuentaCorriente;
use App\Modulos\CuentaCorriente\Servicios\ServicioRecibos;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use App\Nucleo\Reglas\FechaPlausible;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** COBRANZA: formulario de recibo (medios de pago + imputacion a facturas abiertas), ficha del recibo y su anulacion con motivo. */
class ReciboController extends Controller
{
    /** Formulario de un recibo nuevo: facturas abiertas del cliente (mas antiguas primero) y hasta 4 medios de pago. */
    public function create(int $id, ServicioRecibos $s): View
    {
        $cliente = Cliente::withoutGlobalScopes()->findOrFail($id);

        return view('cuenta_corriente.recibo_form', ['cliente' => $cliente, 'abiertas' => $s->facturasAbiertas($id), 'moneda' => LibroCuentaCorriente::MONEDA]);
    }

    /** Emite el recibo con lo cargado; con "imputar automaticamente" reparte el total entre las facturas mas antiguas. */
    public function store(Request $p, int $id, ServicioRecibos $s): RedirectResponse
    {
        Cliente::withoutGlobalScopes()->findOrFail($id);
        $d = $p->validate(['fecha' => ['required', 'date_format:Y-m-d', new FechaPlausible()], 'pagos' => ['required', 'array'], 'pagos.*.medio' => ['nullable', 'in:transferencia,cheque,efectivo,otro'],
            'pagos.*.monto' => ['nullable', 'numeric', 'min:0'], 'pagos.*.referencia' => ['nullable', 'string', 'max:80'], 'imputar' => ['nullable', 'array'], 'imputar.*' => ['nullable', 'numeric', 'min:0'],
            'observaciones' => ['nullable', 'string', 'max:500']]);
        $pagos = array_filter($d['pagos'], fn ($x) => (float) ($x['monto'] ?? 0) > 0 && ! empty($x['medio']));
        try {
            $recibo = $s->emitir($id, $d['fecha'], $pagos, $d['imputar'] ?? [], $p->boolean('auto'), $d['observaciones'] ?? null);
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->withErrors(['recibo' => $e->getMessage()]);
        }

        return redirect()->route('cuenta_corriente.recibos.show', $recibo->id)->with('ok', 'Recibo ' . $recibo->numero . ' emitido.');
    }

    /** Ficha del recibo: medios de pago, facturas que cancela y lo que quedo a cuenta. */
    public function show(int $rid): View
    {
        $recibo = Recibo::withoutGlobalScopes()->with(['cliente', 'pagos', 'imputaciones.liquidacion', 'estado'])->findOrFail($rid);

        return view('cuenta_corriente.recibo_show', ['recibo' => $recibo, 'moneda' => LibroCuentaCorriente::MONEDA]);
    }

    /** Anula el recibo (con motivo): las facturas que cancelaba vuelven a quedar abiertas y el saldo del cliente sube. */
    public function anular(Request $p, int $rid, ServicioRecibos $s): RedirectResponse
    {
        $motivo = $p->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']])['motivo'];
        try {
            $s->anular(Recibo::withoutGlobalScopes()->findOrFail($rid), $motivo);
        } catch (OperacionNoPermitida $e) {
            return back()->withErrors(['recibo' => $e->getMessage()]);
        }

        return back()->with('ok', 'Recibo anulado.');
    }
}
