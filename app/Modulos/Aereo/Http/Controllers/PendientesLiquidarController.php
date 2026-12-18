<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\LiquidacionAerea;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * TABLERO "SIN LIQUIDAR" (defecto #15 de la referencia: 778 cargos pendientes, casi todos de abril y mayo, sin que nadie los viera):
 * cargos pendientes por cliente y vuelo con su antiguedad, y liquidaciones anuladas que todavia no tienen reemplazo (defecto #7).
 */
class PendientesLiquidarController extends Controller
{
    /** Pendientes agrupados por cliente+vuelo con tramos de antiguedad (dias desde el despacho) y las anuladas sin reemplazo. */
    public function index(): View
    {
        $pendientes = DB::table('aereo_cargos as c')->join('estados as e', 'e.id', '=', 'c.estado_id')->join('clientes as cl', 'cl.id', '=', 'c.cliente_id')->leftJoin('aereo_vuelos as v', 'v.id', '=', 'c.vuelo_id')
            ->where('e.codigo', 'pendiente')->where('c.es_activo', 1)->whereNull('c.liquidacion_id')->where('cl.es_prueba', false)
            ->selectRaw("c.cliente_id, c.vuelo_id, cl.nombre cliente, v.numero_vuelo vuelo, count(*) cargos, sum(c.monto) monto, min(c.despachado_en) desde, datediff(now(), min(c.despachado_en)) dias")
            ->groupBy('c.cliente_id', 'c.vuelo_id', 'cl.nombre', 'v.numero_vuelo')->orderByDesc('dias')->get();
        $tramos = ['hasta 30 días' => [0, 30], '31 a 90 días' => [31, 90], 'más de 90 días' => [91, PHP_INT_MAX]];
        $resumen = collect($tramos)->map(fn ($r) => ['vuelos' => $pendientes->whereBetween('dias', $r)->count(), 'monto' => $pendientes->whereBetween('dias', $r)->sum('monto')]);
        $sinReemplazo = LiquidacionAerea::with(['cliente', 'estado'])->whereHas('estado', fn ($e) => $e->where('codigo', 'anulada'))->whereDoesntHave('reemplazos')->orderByDesc('id')->get();

        return view('aereo.liquidaciones.pendientes', ['pendientes' => $pendientes, 'resumen' => $resumen, 'sinReemplazo' => $sinReemplazo]);
    }
}
