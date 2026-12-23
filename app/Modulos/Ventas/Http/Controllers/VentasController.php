<?php

namespace App\Modulos\Ventas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Ventas\Servicios\ServicioVentas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** PANEL DE VENTAS: vista general para gerencia y desglose por linea de negocio (solo lectura). Los calculos y sus reglas estan en ServicioVentas. */
class VentasController extends Controller
{
    /** Panel general del rango elegido (por defecto, el anio mas reciente con ventas), con filtros de linea y cliente. */
    public function index(Request $peticion, ServicioVentas $ventas): View
    {
        $filtro = $this->filtro($peticion, $ventas);

        return view('ventas.index', ['r' => $ventas->resumen($filtro), 'f' => $filtro, 'fuentes' => ServicioVentas::FUENTES, 'consulta' => $this->consulta($filtro)]);
    }

    /** Desglose de una linea de negocio: todos sus clientes con lo vendido, cobrado y pendiente, en el mismo rango de fechas. */
    public function linea(Request $peticion, ServicioVentas $ventas, string $linea): View
    {
        $filtro = $this->filtro($peticion, $ventas);

        return view('ventas.linea', ['d' => $ventas->detalleLinea($filtro, $linea), 'f' => $filtro, 'fuentes' => ServicioVentas::FUENTES, 'consulta' => $this->consulta($filtro)]);
    }

    /**
     * Lee y valida los filtros de la URL: fechas (desde / hasta, se invierten si vienen al reves), "todo=1" para sin limite de fechas,
     * linea de negocio y texto de cliente. Sin fechas ni "todo", usa el anio mas reciente que tenga ventas.
     */
    private function filtro(Request $peticion, ServicioVentas $ventas): array
    {
        $fecha = fn (string $c) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $peticion->query($c)) && checkdate((int) substr($peticion->query($c), 5, 2), (int) substr($peticion->query($c), 8, 2), (int) substr($peticion->query($c), 0, 4)) ? $peticion->query($c) : null;
        [$desde, $hasta] = [$fecha('desde'), $fecha('hasta')];
        if (! $peticion->boolean('todo') && ! $desde && ! $hasta) {
            $anio = $ventas->anios()->first() ?? (int) now()->format('Y');
            [$desde, $hasta] = [Carbon::create($anio, 1, 1)->toDateString(), Carbon::create($anio, 12, 31)->toDateString()];
        }
        $desde && $hasta && $desde > $hasta && ([$desde, $hasta] = [$hasta, $desde]);
        $linea = array_key_exists((string) $peticion->query('linea'), ServicioVentas::FUENTES) ? $peticion->query('linea') : null;

        return ['desde' => $desde, 'hasta' => $hasta, 'linea' => $linea, 'cliente' => trim(mb_substr((string) $peticion->query('cliente'), 0, 60)) ?: null];
    }

    /** Parametros de la URL que se conservan al navegar entre el panel y el desglose (fechas y cliente; "todo" si no hay fechas). */
    private function consulta(array $filtro): array
    {
        return array_filter(['desde' => $filtro['desde'], 'hasta' => $filtro['hasta'], 'cliente' => $filtro['cliente'], 'todo' => (! $filtro['desde'] && ! $filtro['hasta']) ? 1 : null]);
    }
}
