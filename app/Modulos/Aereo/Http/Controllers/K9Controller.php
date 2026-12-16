<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\K9Bloque;
use App\Modulos\Aereo\Modelos\K9Dia;
use App\Modulos\Aereo\Modelos\K9Factura;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Servicio K9: plan diario (dias y franjas, con quitar por motivo) y facturas del proveedor (solo lectura). */
class K9Controller extends Controller
{
    /** Plan por mes (por defecto el actual) con las horas totales de cada dia. */
    public function index(Request $peticion): View
    {
        $mes = preg_match('/^\d{4}-\d{2}$/', (string) $peticion->query('mes')) ? $peticion->query('mes') : now()->format('Y-m');
        $dias = K9Dia::with('bloques')->whereHas('estado', fn ($e) => $e->where('codigo', 'activo'))->where('fecha', '>=', "{$mes}-01")->where('fecha', '<=', date('Y-m-t', strtotime("{$mes}-01")))->orderBy('fecha')->get();

        return view('aereo.k9.index', ['dias' => $dias, 'mes' => $mes, 'horasMes' => $dias->sum(fn ($d) => $d->bloques->sum(fn ($b) => $b->horas()))]);
    }

    /** Agrega una franja a un dia (lo crea si no existe). Valida que fin > inicio y que no se solape con otra del dia. */
    public function agregarBloque(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate([
            'fecha' => ['required', 'date'], 'hora_inicio' => ['required', 'date_format:H:i'], 'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'tarifa' => ['nullable', 'in:regular,adhoc'], 'autoriza' => ['nullable', 'string', 'max:120'], 'motivo' => ['nullable', 'required_if:tarifa,adhoc', 'string', 'max:1000'],
        ]);
        $dia = K9Dia::firstOrCreate(['fecha' => $d['fecha']], ['estado_id' => Estado::idDe('k9_dia', 'activo')]);
        foreach ($dia->bloques as $b) {
            if ($d['hora_inicio'] < substr($b->hora_fin, 0, 5) && $d['hora_fin'] > substr($b->hora_inicio, 0, 5)) {
                return back()->withInput()->with('error', 'La franja se solapa con otra del mismo día.');
            }
        }
        K9Bloque::create(['dia_id' => $dia->id, 'hora_inicio' => $d['hora_inicio'], 'hora_fin' => $d['hora_fin'], 'tarifa' => $d['tarifa'] ?? null, 'autoriza' => $d['autoriza'] ?? null, 'motivo' => $d['motivo'] ?? null, 'estado_id' => Estado::idDe('k9_bloque', 'activo')]);

        return back()->with('ok', 'Franja agregada.');
    }

    /** Quita una franja (queda inactiva) con motivo obligatorio. */
    public function quitarBloque(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']]);
        K9Bloque::findOrFail($id)->cambiarEstado('inactivo', $d['motivo']);

        return back()->with('ok', 'Franja quitada.');
    }

    /** Lista de facturas del proveedor. */
    public function facturas(): View
    {
        return view('aereo.k9.facturas', ['facturas' => K9Factura::with('estado')->orderByDesc('fecha')->get()]);
    }

    /** Detalle de una factura con sus lineas. */
    public function factura(int $id): View
    {
        return view('aereo.k9.factura', ['f' => K9Factura::with(['estado', 'lineas'])->findOrFail($id)]);
    }
}
