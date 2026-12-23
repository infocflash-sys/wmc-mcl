<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Servicios\ServicioTableroBodega;
use App\Modulos\Maestros\Modelos\Cliente;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** TABLERO DE BODEGA AEREO: estado de cada guia (solo lectura). Los filtros llegan por la URL. */
class TableroBodegaController extends Controller
{
    /** Pantalla con tarjetas por estado y la tabla de guias; por defecto muestra lo que sigue en bodega. */
    public function index(Request $peticion, ServicioTableroBodega $tablero): View
    {
        $filtros = [
            'estado' => (string) $peticion->query('estado', ''),
            'cliente_id' => $peticion->query('cliente_id'),
            'buscar' => (string) $peticion->query('buscar', ''),
            'en_bodega' => $peticion->has('filtrar') ? $peticion->boolean('en_bodega') : true,
        ];

        return view('aereo.tablero.index', $tablero->consultar($filtros) + [
            'filtros' => $filtros,
            'clientes' => Cliente::orderBy('nombre')->get(['id', 'nombre']),
            'estados' => ServicioTableroBodega::ESTADOS,
        ]);
    }
}
