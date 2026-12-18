<?php

namespace App\Modulos\Maestros\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Maestros\Modelos\Cliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * FICHA del cliente: muestra sus datos junto con sus contactos y direcciones, y guarda las notas internas.
 * El alta y edicion de contactos y de direcciones viven en ClienteContactoController y ClienteDireccionController.
 */
class ClienteFichaController extends Controller
{
    /** Ficha completa: datos del cliente, contactos (el principal primero) y direcciones. Un usuario externo solo llega a la suya. */
    public function show(int $id): View
    {
        $cliente = Cliente::with('estado')->findOrFail($id);

        return view('maestros.clientes.show', [
            'cliente' => $cliente,
            'contactos' => $cliente->contactos()->with('estado')->orderByDesc('es_principal')->orderBy('nombre')->get(),
            'direcciones' => $cliente->direcciones()->with('estado')->orderBy('tipo')->get(),
            'partes' => $cliente->partes()->with('estado')->orderBy('tipo')->orderBy('nombre')->get(),
        ]);
    }

    /** Guarda las notas internas del cliente (hasta 2000 caracteres); queda auditado como cualquier modificacion. */
    public function notas(Request $peticion, int $id): RedirectResponse
    {
        $datos = $peticion->validate(['notas' => ['nullable', 'string', 'max:2000']]);
        Cliente::findOrFail($id)->fill($datos)->save();

        return back()->with('ok', 'Notas guardadas.');
    }
}
