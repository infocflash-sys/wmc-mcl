<?php

namespace App\Modulos\Almacen\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Almacen\Modelos\AlmLiquidacion;
use App\Modulos\Almacen\Modelos\Despacho;
use App\Modulos\Almacen\Modelos\ServicioOrden;
use App\Modulos\Almacen\Modelos\SrvLiquidacion;
use App\Modulos\Almacen\Servicios\ServicioLiquidacionesAlmacen;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * LIQUIDACIONES DE ALMACEN Y DE SERVICIOS DE BODEGA: lista, armado desde un despacho o una orden, ficha y cambios de estado (emitir, cobrar
 * en bodega, anular con motivo). La logica esta en `ServicioLiquidacionesAlmacen`.
 */
class LiquidacionAlmacenController extends Controller
{
    /** Lista del circuito elegido con filtros de numero y estado, y el total emitido/por cobrar. */
    public function index(Request $peticion): View
    {
        $bodega = $peticion->circuito === 'bodega';
        $q = ($bodega ? SrvLiquidacion::with(['cliente', 'estado']) : AlmLiquidacion::with(['cliente', 'estado']))->orderByDesc('id');
        $peticion->filled('q') && $q->where('numero', 'like', '%' . trim($peticion->q) . '%');
        $peticion->filled('estado') && $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));
        $porCobrar = $bodega ? (clone $q)->reorder()->whereHas('estado', fn ($e) => $e->where('codigo', 'emitida'))->sum('total') : null;

        return view('almacen.liquidaciones.index', ['bodega' => $bodega, 'liquidaciones' => $q->paginate(40)->withQueryString(), 'porCobrar' => $porCobrar]);
    }

    /** Arma la liquidacion de un despacho (almacen) o de una orden de servicio (bodega). */
    public function generar(Request $peticion, ServicioLiquidacionesAlmacen $s): RedirectResponse
    {
        $d = $peticion->validate(['circuito' => ['required', 'in:almacen,bodega'], 'referencia' => ['required', 'integer'], 'plazo_dias' => ['nullable', 'integer', 'between:0,180']]);
        try {
            if ($d['circuito'] === 'almacen') {
                $liq = $s->generarDeDespacho(Despacho::findOrFail($d['referencia']), $d['plazo_dias'] ?? null);
            } else {
                $liq = $s->generarDeOrden(ServicioOrden::findOrFail($d['referencia']), isset($d['plazo_dias']) ? 'N' . $d['plazo_dias'] : null, $d['plazo_dias'] ?? null);
            }
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('almacen.liquidaciones.show', [$d['circuito'], $liq->id])->with('ok', 'Liquidación generada: ' . $liq->numero);
    }

    /** Ficha de una liquidacion con sus cargos o lineas. */
    public function show(string $circuito, int $id): View
    {
        $bodega = $circuito === 'bodega';
        $liq = $bodega ? SrvLiquidacion::with(['cliente', 'estado', 'lineas'])->findOrFail($id) : AlmLiquidacion::with(['cliente', 'estado', 'cargos.estado'])->findOrFail($id);

        return view('almacen.liquidaciones.show', ['bodega' => $bodega, 'liq' => $liq]);
    }

    /** Emitir, cobrar (solo bodega) o anular (con motivo). */
    public function estado(Request $peticion, string $circuito, int $id, string $accion, ServicioLiquidacionesAlmacen $s): RedirectResponse
    {
        $destino = ['emitir' => 'emitida', 'cobrar' => 'pagada', 'anular' => 'anulada'][$accion] ?? abort(404);
        abort_if($accion === 'cobrar' && $circuito !== 'bodega', 404);
        abort_if($accion === 'anular' && ! $peticion->user()->tienePermiso('almacen.liquidaciones.anular'), 403);
        $motivo = $accion === 'anular' ? $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']])['motivo'] : null;
        try {
            $circuito === 'bodega' ? $s->cambiarBodega(SrvLiquidacion::findOrFail($id), $destino, $motivo) : $s->cambiarAlmacen(AlmLiquidacion::findOrFail($id), $destino, $motivo);
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Liquidación ' . $destino . '.');
    }
}
