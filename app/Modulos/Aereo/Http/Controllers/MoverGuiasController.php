<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\ServicioMoverGuias;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Cambio de vuelo de una guia (ver ServicioMoverGuias): pide vuelo destino y motivo, y avisa que ULD cambiaron o perdieron guias. */
class MoverGuiasController extends Controller
{
    /** Mueve la guia al vuelo elegido; si una regla lo impide, vuelve con el motivo del rechazo. */
    public function mover(Request $peticion, int $id, ServicioMoverGuias $servicio): RedirectResponse
    {
        $datos = $peticion->validate(['vuelo_id' => ['required', 'exists:aereo_vuelos,id'], 'motivo' => ['required', 'string', 'max:500']]);
        try {
            $r = $servicio->mover([$id], Vuelo::findOrFail($datos['vuelo_id']), $datos['motivo']);
        } catch (OperacionNoPermitida $e) {
            return back()->withErrors(['vuelo_id' => $e->getMessage()]);
        }
        $aviso = 'Guía movida al nuevo vuelo.';
        $aviso .= $r['ulds_movidas'] ? ' ULD que cambió de vuelo: ' . implode(', ', $r['ulds_movidas']) . '.' : '';
        $aviso .= $r['ulds_con_guias_quitadas'] ? ' Se sacó la guía de la ULD: ' . implode(', ', $r['ulds_con_guias_quitadas']) . '.' : '';

        return back()->with('ok', $aviso);
    }
}
