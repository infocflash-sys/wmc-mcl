<?php

namespace App\Modulos\Maestros\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Modulos\Maestros\Modelos\ClienteContacto;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * CONTACTOS de un cliente: alta, edicion y activacion/desactivacion con motivo (nunca se borran).
 * Siempre se busca el contacto DENTRO del cliente de la URL, asi no se puede tocar el de otro cliente.
 * Regla: un solo contacto principal vigente por cliente (marcar uno nuevo le quita la marca al anterior).
 */
class ClienteContactoController extends Controller
{
    /** Crea un contacto (sin $contacto) o actualiza uno existente. Exige al menos un correo o un telefono validos. */
    public function guardar(Request $peticion, int $id, ?int $contacto = null): RedirectResponse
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

    /** Activa o desactiva un contacto con motivo; un contacto inactivo deja de ser el principal. */
    public function estado(Request $peticion, int $id, int $contacto): RedirectResponse
    {
        $registro = Cliente::findOrFail($id)->contactos()->findOrFail($contacto);
        $datos = $peticion->validate(['estado' => ['required', Rule::in(['activo', 'inactivo'])], 'motivo' => ['required', 'string', 'max:255']]);
        if ($datos['estado'] === 'inactivo' && $registro->es_principal) {
            $registro->fill(['es_principal' => false])->save();   // un contacto inactivo no puede quedar como principal
        }
        $registro->cambiarEstado($datos['estado'], $datos['motivo']);

        return back()->with('ok', 'Estado del contacto actualizado.');
    }
}
