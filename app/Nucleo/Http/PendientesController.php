<?php

namespace App\Nucleo\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Emergente de PENDIENTES DE PRODUCCION: el boton "Aceptar" lo oculta durante la sesion actual (vuelve a aparecer al ingresar
 * de nuevo). No guarda nada en la base: es solo un aviso para el equipo interno.
 */
class PendientesController
{
    /** Marca el emergente como aceptado en esta sesion y vuelve a la pantalla de origen. */
    public function aceptar(Request $peticion): RedirectResponse
    {
        $peticion->session()->put('pendientes_aceptados', true);

        return redirect()->back(fallback: route('panel'));
    }
}
