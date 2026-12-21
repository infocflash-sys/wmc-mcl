<?php

namespace App\Modulos\Kpi\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Kpi\Servicios\ServicioKpi;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** TABLEROS DE KPI Y COSTOS: indice, tiempos por cliente, metas por ULD y costos por dia. Todo de solo lectura. */
class KpiController extends Controller
{
    /** Indice con los tres tableros. */
    public function index(): View
    {
        return view('kpi.index');
    }

    /** Un tablero; el mes se elige con ?mes=AAAA-MM (por defecto el mas reciente con datos). */
    public function tablero(Request $peticion, string $tablero, ServicioKpi $kpi): View
    {
        $meses = match ($tablero) { 'costos' => $kpi->mesesDeCostos(), 'posiciones' => $kpi->mesesDePosiciones(), default => $kpi->mesesDeTiempos() };
        $mes = preg_match('/^\d{4}-\d{2}$/', (string) $peticion->mes) ? $peticion->mes : ($meses->first() ?? now()->format('Y-m'));
        $datos = match ($tablero) {
            'tiempos' => ['t' => $kpi->tiempos($mes)],
            'metas' => ['metas' => $kpi->metas()],
            'costos' => ['c' => $kpi->costos($mes)],
            'posiciones' => ['p' => $kpi->posiciones($mes)],
            'skids' => ['s' => $kpi->skids()],
        };

        return view('kpi.' . $tablero, $datos + ['meses' => $meses, 'mes' => $mes]);
    }
}
