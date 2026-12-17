<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Servicios\ServicioAjustesCargos;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Acciones sobre cargos que tambien hace la produccion de MCL: ajustar tarifa, exonerar el minimo, cargo manual y recuperar faltantes. */
class CargoAjustesController extends Controller
{
    /** Ajusta la tarifa de un cargo pendiente (motivo obligatorio; queda la original). */
    public function ajustar(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['tarifa' => ['required', 'numeric', 'min:0', 'max:100000'], 'motivo' => ['required', 'string', 'min:5', 'max:255']]);

        return $this->intentar(fn () => ServicioAjustesCargos::ajustarTarifa(Cargo::findOrFail($id), (float) $d['tarifa'], $d['motivo']), 'Tarifa ajustada.');
    }

    /** Exonera el minimo de un cargo pendiente (motivo obligatorio). */
    public function exonerar(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']]);

        return $this->intentar(fn () => ServicioAjustesCargos::exonerarMinimo(Cargo::findOrFail($id), $d['motivo']), 'Mínimo exonerado.');
    }

    /** Agrega un cargo manual por guia (AWB) o por vuelo/referencia. */
    public function manual(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate([
            'concepto_id' => ['required', 'integer', 'exists:tarifa_conceptos,id'], 'awb' => ['nullable', 'string', 'max:20'], 'cliente_id' => ['required_without:awb', 'nullable', 'integer', 'exists:clientes,id'],
            'referencia' => ['nullable', 'string', 'max:60'], 'nombre_cargo' => ['nullable', 'string', 'max:120'], 'cantidad' => ['required', 'numeric', 'gt:0'], 'tarifa' => ['required', 'numeric', 'min:0'],
        ]);
        if (! empty($d['awb'])) {
            $guia = Guia::withoutGlobalScopes()->where('awb_normalizado', preg_replace('/\D/', '', $d['awb']))->first();
            if (! $guia) {
                return back()->withInput()->with('error', 'No existe una guía con ese AWB.');
            }
            $d['guia_id'] = $guia->id;
        }

        return $this->intentar(fn () => ServicioAjustesCargos::crearManual($d), 'Cargo manual agregado.');
    }

    /** Genera los cargos que le faltaban a una guia ya despachada. */
    public function recuperar(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate(['awb' => ['required', 'string', 'max:20']]);
        $guia = Guia::withoutGlobalScopes()->where('awb_normalizado', preg_replace('/\D/', '', $d['awb']))->first();
        if (! $guia) {
            return back()->with('error', 'No existe una guía con ese AWB.');
        }
        try {
            $n = ServicioAjustesCargos::recuperar($guia);
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', $n ? "Se recuperaron {$n} cargos." : 'La guía ya tenía todos sus cargos.');
    }

    /** Ejecuta y devuelve con aviso u error de negocio. */
    private function intentar(\Closure $operacion, string $ok): RedirectResponse
    {
        try {
            $operacion();
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', $ok);
    }
}
