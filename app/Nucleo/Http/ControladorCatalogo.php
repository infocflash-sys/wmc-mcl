<?php

namespace App\Nucleo\Http;

use App\Http\Controllers\Controller;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Controlador base para catalogos simples (alta, edicion, listado y cambio de estado).
 * No existe la accion "eliminar": solo se cambia el estado, con motivo.
 *
 * Cada catalogo concreto solo declara `modelo()` y `config()`; las vistas son genericas
 * (resources/views/catalogos). Estructura evolutiva: un catalogo nuevo = una clase pequena + sus rutas.
 *
 * Formato de `config()`:
 *   titulo   => 'Clientes'
 *   ruta     => 'clientes'                 (prefijo de los nombres de ruta: clientes.index, clientes.create...)
 *   permiso  => 'maestros.clientes'        (se completa con .ver .crear .modificar .cambiar_estado)
 *   campos   => lista de ['campo','etiqueta','tipo' (text|number|select),'reglas'[],'unico'?,'mayusculas'?,'opciones'?,'listar'?]
 *   estados  => ['activo' => 'Activo', ...] opciones del selector de estado
 */
abstract class ControladorCatalogo extends Controller
{
    /** Clase Eloquent del catalogo. */
    abstract protected function modelo(): string;

    /** Declaracion del catalogo (ver formato arriba). */
    abstract protected function config(): array;

    public function index(): View
    {
        $clase = $this->modelo();
        $registros = $clase::with('estado')->orderBy('id')->paginate(30);

        return view('catalogos.index', ['config' => $this->config(), 'registros' => $registros]);
    }

    public function create(): View
    {
        $clase = $this->modelo();

        return view('catalogos.formulario', ['config' => $this->config(), 'registro' => new $clase()]);
    }

    public function store(Request $peticion): RedirectResponse
    {
        $datos = $this->validar($peticion, null);
        $clase = $this->modelo();

        // Todo elemento nace 'activo' (su estado inicial queda en el historial).
        $registro = new $clase($datos);
        $registro->estado_id = Estado::idDe($registro->entidadDeEstados(), 'activo');
        $registro->save();

        return redirect()->route($this->config()['ruta'] . '.index')->with('ok', 'Registro creado.');
    }

    public function edit(int $id): View
    {
        $clase = $this->modelo();

        return view('catalogos.formulario', ['config' => $this->config(), 'registro' => $clase::findOrFail($id)]);
    }

    public function update(Request $peticion, int $id): RedirectResponse
    {
        $clase = $this->modelo();
        $registro = $clase::findOrFail($id);
        $registro->fill($this->validar($peticion, $registro))->save();

        return redirect()->route($this->config()['ruta'] . '.index')->with('ok', 'Registro actualizado.');
    }

    /** Cambia el estado exigiendo motivo (es la unica forma de "dar de baja"). */
    public function cambiarEstado(Request $peticion, int $id): RedirectResponse
    {
        $datos = $peticion->validate([
            'estado' => ['required', Rule::in(array_keys($this->config()['estados']))],
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        $clase = $this->modelo();
        $clase::findOrFail($id)->cambiarEstado($datos['estado'], $datos['motivo']);

        return redirect()->route($this->config()['ruta'] . '.index')->with('ok', 'Estado actualizado.');
    }

    /** Arma las reglas de validacion desde la declaracion de campos y devuelve los datos validados. */
    private function validar(Request $peticion, ?Model $registro): array
    {
        $reglas = [];
        $tabla = (new ($this->modelo()))->getTable();

        foreach ($this->config()['campos'] as $campo) {
            $nombre = $campo['campo'];

            // Casillas: sin marcar no llega nada; se normaliza a verdadero/falso antes de validar.
            if (($campo['tipo'] ?? '') === 'checkbox') {
                $peticion->merge([$nombre => $peticion->boolean($nombre)]);
                $campo['reglas'] = ['boolean'];
            }

            // Codigos en mayusculas y sin espacios sobrantes, antes de validar.
            if (! empty($campo['mayusculas']) && $peticion->has($nombre)) {
                $peticion->merge([$nombre => mb_strtoupper(trim((string) $peticion->input($nombre)))]);
            }

            $regla = $campo['reglas'] ?? [];
            if (! empty($campo['unico'])) {
                $regla[] = Rule::unique($tabla, $nombre)->ignore($registro?->getKey());
            }
            $reglas[$nombre] = $regla;
        }

        return $peticion->validate($reglas);
    }
}
