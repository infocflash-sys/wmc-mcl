<?php

namespace App\Nucleo\Idioma;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Cambia el idioma de la interfaz (es/en), lo recuerda en sesion y cookie y vuelve a la pantalla donde estaba el usuario. */
class IdiomaController extends Controller
{
    /** Guarda el idioma elegido; cualquier valor desconocido se ignora. */
    public function cambiar(Request $peticion, string $codigo): RedirectResponse
    {
        abort_unless(in_array($codigo, FijarIdioma::IDIOMAS, true), 404);
        $peticion->session()->put('idioma', $codigo);

        return redirect()->back(fallback: route('panel'))->withCookie(cookie('idioma', $codigo, 60 * 24 * 365));
    }
}
