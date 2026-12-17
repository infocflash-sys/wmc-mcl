<?php

namespace App\Modulos\Transporte\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Transporte\Modelos\Factura;
use App\Modulos\Transporte\Modelos\Proveedor;
use App\Modulos\Transporte\Servicios\ServicioTransporte;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** FACTURAS DE PROVEEDORES DE TRANSPORTE: lista, carga con lineas, ficha y cambios de estado (sin dudas, confirmar, anular con motivo). */
class FacturaController extends Controller
{
    /** Lista con filtros de proveedor y estado y el total vigente. */
    public function index(Request $peticion): View
    {
        $q = Factura::with(['proveedor', 'estado'])->orderByDesc('fecha')->orderByDesc('id');
        $peticion->filled('estado') && $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));
        $peticion->filled('proveedor_id') && $q->where('proveedor_id', $peticion->proveedor_id);
        $vigente = (clone $q)->reorder()->whereHas('estado', fn ($e) => $e->where('codigo', '!=', 'anulada'))->sum('total');

        return view('transporte.facturas.index', ['facturas' => $q->paginate(40)->withQueryString(), 'vigente' => $vigente, 'proveedores' => Proveedor::orderBy('nombre')->get(['id', 'nombre'])]);
    }

    /** Carga una factura; las lineas llegan como texto "tipo; descripcion; cantidad; tarifa; monto" una por renglon. */
    public function store(Request $peticion, ServicioTransporte $s): RedirectResponse
    {
        $d = $peticion->validate(['numero' => ['required', 'string', 'max:40'], 'proveedor_id' => ['required', 'exists:trp_proveedores,id'], 'tipo_doc' => ['required', 'in:factura,nota_credito'],
            'fecha' => ['required', 'date'], 'vence' => ['nullable', 'date'], 'total' => ['required', 'numeric'], 'lineas' => ['required', 'string']]);
        $lineas = collect(preg_split('/\R/', trim($d['lineas'])))->filter()->map(function ($r) {
            [$tipo, $desc, $cant, $tarifa, $monto] = array_pad(array_map('trim', explode(';', $r)), 5, null);

            return ['tipo' => mb_substr(strtoupper((string) $tipo), 0, 20), 'descripcion' => $desc, 'cantidad' => is_numeric($cant) ? $cant : null, 'tarifa' => is_numeric($tarifa) ? $tarifa : null, 'monto' => is_numeric($monto) ? $monto : 0];
        })->all();
        unset($d['lineas']);
        $f = $s->cargarFactura($d, $lineas);

        return redirect()->route('transporte.facturas.show', $f->id)->with('ok', 'Factura cargada (' . $f->estado->nombre . ').');
    }

    /** Ficha con sus lineas. */
    public function show(int $id): View
    {
        return view('transporte.facturas.show', ['f' => Factura::with(['proveedor', 'estado', 'lineas', 'duplicadaDe'])->findOrFail($id)]);
    }

    /** Pasar a sin dudas, confirmar o anular (anular exige motivo). */
    public function estado(Request $peticion, int $id, string $accion): RedirectResponse
    {
        $destino = ['sin_dudas' => 'sin_dudas', 'confirmar' => 'confirmada', 'anular' => 'anulada'][$accion] ?? abort(404);
        abort_unless($peticion->user()->tienePermiso($accion === 'anular' ? 'transporte.facturas.anular' : 'transporte.facturas.aprobar'), 403);
        $motivo = $accion === 'anular' ? $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']])['motivo'] : null;
        $f = Factura::findOrFail($id);
        try {
            $f->cambiarEstado($destino, $motivo);
            $motivo && $f->update(['motivo_anulacion' => $motivo]);
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Factura ' . $f->fresh()->estado->nombre . '.');
    }
}
