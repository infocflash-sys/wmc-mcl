<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Http\Acciones;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Base de los controladores del modulo aereo: la accion de cambio de estado y utilidades comunes.
 * Los controladores concretos solo declaran como encontrar su elemento (`encontrar`) y sus pantallas.
 */
abstract class ControladorAereo extends Controller
{
    /** Devuelve el elemento a operar (o 404). */
    abstract protected function encontrar(int $id): Model;

    /** Nombre de ruta a la que volver despues de la accion (la ficha del elemento). */
    abstract protected function rutaFicha(Model $modelo): string;

    /**
     * Ejecuta una accion de cambio de estado del catalogo `Acciones` (abrir, cerrar, despachar, cancelar...).
     * Las reglas de negocio las valida el modelo; aqui solo se traduce el rechazo a un mensaje claro.
     */
    public function accion(Request $peticion, int $id): RedirectResponse
    {
        $datos = $peticion->validate([
            'accion' => ['required', 'string', 'max:30'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);
        $modelo = $this->encontrar($id);

        try {
            $mensaje = Acciones::ejecutar($modelo, $datos['accion'], $datos['motivo'] ?? null, $peticion->user());
        } catch (OperacionNoPermitida $e) {
            return redirect($this->rutaFicha($modelo))->with('error', $e->getMessage());
        }

        return redirect($this->rutaFicha($modelo))->with('ok', $mensaje);
    }

    /** Estados de una entidad, para los selectores de filtro: codigo => nombre. */
    protected function estadosDe(string $entidad): array
    {
        return Estado::where('entidad', $entidad)->orderBy('id')->pluck('nombre', 'codigo')->all();
    }
}
