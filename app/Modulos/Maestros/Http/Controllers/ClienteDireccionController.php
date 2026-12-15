<?php

namespace App\Modulos\Maestros\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Modulos\Maestros\Modelos\ClienteDireccion;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * DIRECCIONES de un cliente (fiscal, comercial, entrega, retiro): alta, edicion y activacion/desactivacion con motivo.
 * Nunca se borran. Siempre se busca la direccion DENTRO del cliente de la URL.
 */
class ClienteDireccionController extends Controller
{
    /** Crea una direccion (sin $direccion) o actualiza una existente; el pais se normaliza a 2 letras mayusculas (ISO). */
    public function guardar(Request $peticion, int $id, ?int $direccion = null): RedirectResponse
    {
        $cliente = Cliente::findOrFail($id);
        $peticion->merge(['pais_codigo' => mb_strtoupper(trim((string) $peticion->input('pais_codigo')))]);
        $datos = $peticion->validate([
            'tipo' => ['required', Rule::in(array_keys(ClienteDireccion::TIPOS))],
            'linea1' => ['required', 'string', 'max:160'],
            'linea2' => ['nullable', 'string', 'max:160'],
            'ciudad' => ['required', 'string', 'max:80'],
            'provincia_estado' => ['nullable', 'string', 'max:80'],
            'codigo_postal' => ['nullable', 'string', 'max:20'],
            'pais_codigo' => ['required', 'alpha', 'size:2'],
        ]);

        $registro = $direccion ? $cliente->direcciones()->findOrFail($direccion) : new ClienteDireccion(['cliente_id' => $cliente->id]);
        $registro->fill($datos);
        if (! $registro->exists) {
            $registro->estado_id = Estado::idDe('cliente_direccion', 'activo');
        }
        $registro->save();

        return back()->with('ok', $direccion ? 'Dirección actualizada.' : 'Dirección agregada.');
    }

    /** Activa o desactiva una direccion con motivo (nunca se borra). */
    public function estado(Request $peticion, int $id, int $direccion): RedirectResponse
    {
        $registro = Cliente::findOrFail($id)->direcciones()->findOrFail($direccion);
        $datos = $peticion->validate(['estado' => ['required', Rule::in(['activo', 'inactivo'])], 'motivo' => ['required', 'string', 'max:255']]);
        $registro->cambiarEstado($datos['estado'], $datos['motivo']);

        return back()->with('ok', 'Estado de la dirección actualizado.');
    }
}
