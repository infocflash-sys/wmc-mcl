<?php

namespace App\Modulos\Transporte\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * KPI DE TRANSPORTE (solo lectura sobre el volcado `transp_hechos_*`, desde 2026-10-01): entregas y recogidas por mes y proveedor con kg y
 * costo estimado de la referencia (en centavos). El costo es el que la referencia calculo con su tarifa: aca no se recalcula.
 */
class KpiTransporteController extends Controller
{
    /** Totales por mes y proveedor de entregas y recogidas. */
    public function index(): View
    {
        $entregas = DB::table('transp_hechos_entrega')->selectRaw("date_format(dia,'%Y-%m') mes, proveedor, count(*) n, sum(ulds) ulds, sum(kg) kg, sum(costo_est_cent)/100 costo, sum(fuera_horario) fuera")
            ->groupBy('mes', 'proveedor')->orderByDesc('mes')->get();
        $recogidas = DB::table('transp_hechos_recogida')->selectRaw("date_format(dia,'%Y-%m') mes, proveedor, count(*) n, sum(kg) kg, sum(costo_est_cent)/100 costo")
            ->groupBy('mes', 'proveedor')->orderByDesc('mes')->get();

        return view('transporte.kpi.index', ['entregas' => $entregas, 'recogidas' => $recogidas]);
    }
}
