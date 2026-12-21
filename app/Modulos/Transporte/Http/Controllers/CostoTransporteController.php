<?php

namespace App\Modulos\Transporte\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Transporte\Servicios\CostoTransporte;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Calculadora de costo estimado del transporte tercerizado (GEO por viaje, COT por semana) con la tarifa vigente en la fecha elegida. */
class CostoTransporteController extends Controller
{
    /** Muestra la calculadora y, si se enviaron datos, el resultado de cada modalidad. */
    public function index(Request $peticion, CostoTransporte $costos): View
    {
        $fecha = Carbon::parse($peticion->input('fecha', now()->toDateString()));
        $geo = $costos->reglas('GEO', $fecha);
        $cot = $costos->reglas('COT', $fecha);
        $res = [];

        if ($geo && $peticion->filled('ulds')) {
            $res['entrega'] = $costos->entregaGeo((int) $peticion->input('ulds'), $geo);
        }
        if ($geo && $peticion->filled('lineas')) {
            $lineas = [];
            foreach (preg_split('/\R/', trim($peticion->input('lineas'))) as $texto) {
                if (preg_match('/^(BUP|LOOSE)\s*[,;\s]\s*([\d.]+)?\s*[,;\s]?\s*(\d+)?$/i', trim($texto), $m)) {
                    $lineas[] = ['tipo' => strtoupper($m[1]), 'kg' => (float) ($m[2] ?? 0), 'unidades' => (int) ($m[3] ?? 1) ?: 1];
                }
            }
            $res['recogida'] = $costos->recogidaGeo($lineas, $geo);
        }
        if ($cot && $peticion->filled('camiones')) {
            $res['semana'] = $costos->semanalCot(array_combine(range(1, 7), array_pad(array_map('intval', (array) $peticion->input('camiones')), 7, 0)), (int) $peticion->input('fuera_horario', 0), $cot);
        }

        return view('transporte.costos.index', ['fecha' => $fecha, 'geo' => $geo, 'cot' => $cot, 'res' => $res]);
    }
}
