<?php

namespace App\Modulos\Ventas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Ventas\Servicios\ServicioVentas;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** PANEL DE VENTAS: vista general para gerencia de lo facturado (solo lectura). Los calculos y sus reglas estan en ServicioVentas. */
class VentasController extends Controller
{
    /** Panel de un anio (por defecto el mas reciente con ventas), con filtro opcional por linea de negocio. */
    public function index(Request $peticion, ServicioVentas $ventas): View
    {
        $anios = $ventas->anios();
        $anio = $peticion->query('anio') === 'todos' ? null : ((int) $peticion->query('anio') ?: $anios->first());
        $anio && ! $anios->contains($anio) && ($anio = $anios->first());
        $linea = array_key_exists((string) $peticion->query('linea'), ServicioVentas::FUENTES) ? $peticion->query('linea') : null;

        return view('ventas.index', ['r' => $ventas->resumen($anio, $linea), 'anios' => $anios, 'anio' => $anio, 'linea' => $linea, 'fuentes' => ServicioVentas::FUENTES]);
    }
}
