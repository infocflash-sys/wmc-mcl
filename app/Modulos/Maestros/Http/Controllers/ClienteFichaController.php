<?php

namespace App\Modulos\Maestros\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Modulos\Maestros\Modelos\ClienteContacto;
use App\Modulos\Maestros\Modelos\ClienteDireccion;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Ficha del cliente: datos, contactos y direcciones. Contactos y direcciones se agregan, editan y desactivan (con motivo);
 * nunca se borran. Siempre se busca el contacto/direccion DENTRO del cliente de la URL (no se puede tocar uno ajeno).
 * Regla: un solo contacto principal vigente por cliente (marcar uno nuevo le quita la marca al anterior).
 */
class ClienteFichaController extends Controller
{
    public function show(int $id): View
    {
        $cliente = Cliente::with('estado')->findOrFail($id);

        return view('maestros.clientes.show', [
            'cliente' => $cliente,
            'contactos' => $cliente->contactos()->with('estado')->orderByDesc('es_principal')->orderBy('nombre')->get(),
            'direcciones' => $cliente->direcciones()->with('estado')->orderBy('tipo')->get(),
        ]);
    }

    public function notas(Request $peticion, int $id): RedirectResponse
    {
        $datos = $peticion->validate(['notas' => ['nullable', 'string', 'max:2000']]);
        Cliente::findOrFail($id)->fill($datos)->save();

        return back()->with('ok', 'Notas guardadas.');
    }

    // --- Contactos ---

    public function guardarContacto(Request $peticion, int $id, ?int $contacto = null): RedirectResponse
    {
        $cliente = Cliente::findOrFail($id);
        $datos = $peticion->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'cargo' => ['nullable', 'string', 'max:80'],
            'tipo' => ['required', Rule::in(array_keys(ClienteContacto::TIPOS))],
            'email' => ['nullable', 'email', 'max:160'],
            'telefono' => ['nullable', 'string', 'max:40', 'regex:/^[0-9 +().\-]+$/'],
        ], ['telefono.regex' => 'El teléfono solo admite números, espacios y + ( ) . -']);
        if (blank($datos['email'] ?? null) && blank($datos['telefono'] ?? null)) {
            return back()->withErrors(['email' => 'Indique al menos un correo o un teléfono.'])->withInput();
        }
        $datos['es_principal'] = $peticion->boolean('es_principal');

        DB::transaction(function () use ($cliente, $datos, $contacto) {
            $registro = $contacto ? $cliente->contactos()->findOrFail($contacto) : new ClienteContacto(['cliente_id' => $cliente->id]);
            if ($datos['es_principal']) {   // un solo principal: se la quitamos a los demas del cliente
                $cliente->contactos()->where('es_principal', true)->when($registro->exists, fn ($q) => $q->where('id', '<>', $registro->id))->get()->each(fn ($c) => $c->fill(['es_principal' => false])->save());
            }
            $registro->fill($datos);
            if (! $registro->exists) {
                $registro->estado_id = Estado::idDe('cliente_contacto', 'activo');
            }
            $registro->save();
        });

        return back()->with('ok', $contacto ? 'Contacto actualizado.' : 'Contacto agregado.');
    }

    public function estadoContacto(Request $peticion, int $id, int $contacto): RedirectResponse
    {
        $registro = Cliente::findOrFail($id)->contactos()->findOrFail($contacto);
        $datos = $peticion->validate(['estado' => ['required', Rule::in(['activo', 'inactivo'])], 'motivo' => ['required', 'string', 'max:255']]);
        if ($datos['estado'] === 'inactivo' && $registro->es_principal) {
            $registro->fill(['es_principal' => false])->save();   // un contacto inactivo no puede quedar como principal
        }
        $registro->cambiarEstado($datos['estado'], $datos['motivo']);

        return back()->with('ok', 'Estado del contacto actualizado.');
    }

    // --- Direcciones ---

    public function guardarDireccion(Request $peticion, int $id, ?int $direccion = null): RedirectResponse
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

    public function estadoDireccion(Request $peticion, int $id, int $direccion): RedirectResponse
    {
        $registro = Cliente::findOrFail($id)->direcciones()->findOrFail($direccion);
        $datos = $peticion->validate(['estado' => ['required', Rule::in(['activo', 'inactivo'])], 'motivo' => ['required', 'string', 'max:255']]);
        $registro->cambiarEstado($datos['estado'], $datos['motivo']);

        return back()->with('ok', 'Estado de la dirección actualizado.');
    }
}
