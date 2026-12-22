<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Servicios\ServicioCruceGuiasCargos;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pantalla del CRUCE GUIAS <-> CARGOS: muestra, por cliente, cuantas guias despachadas estan facturadas, tienen cargo sin facturar,
 * no tienen cargo o fueron cobradas en otro vuelo. Es de solo lectura (no corrige: igual que el chequeo de la referencia).
 */
class CruceGuiasCargosController extends Controller
{
    /** Arma el reporte; filtros opcionales por cliente, desde cuando (fecha de salida del vuelo) y solo las guias con problema. */
    public function index(Request $request, ServicioCruceGuiasCargos $servicio): View
    {
        $guias = $servicio->guias($request->integer('cliente_id') ?: null, $request->input('desde') ?: null);
        $resumen = $servicio->resumen($guias);
        $detalle = $guias->whereIn('categoria', $request->boolean('todas') ? array_keys(ServicioCruceGuiasCargos::CATEGORIAS) : ['sin_cargo', 'vuelo_distinto'])->sortBy('cliente')->take(300);

        return view('aereo.cruce_guias_cargos.index', ['resumen' => $resumen, 'detalle' => $detalle, 'total' => $guias->count(), 'categorias' => ServicioCruceGuiasCargos::CATEGORIAS]);
    }
}
