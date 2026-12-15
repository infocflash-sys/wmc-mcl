<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Nucleo\Correcciones\PuntoNoRetorno;
use App\Nucleo\Correcciones\ServicioCorrecciones;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * ABM de PUNTOS DE NO RETORNO: reglas editables que dicen desde que estado ya no se puede corregir un registro.
 * Se pueden crear y activar/desactivar (con motivo); nunca se borran. Las combinaciones posibles salen de lo que cada
 * modulo declara en config/correcciones.php (entidad a corregir, entidades relacionadas cuyo estado se mira y campos).
 */
class PuntoNoRetornoController extends Controller
{
    /**
     * Lista las reglas y arma las combinaciones posibles (entidad a corregir + entidad cuyo estado se
     * mira) a partir de lo que declara cada modulo.
     */
    public function index(): View
    {
        $defs = ServicioCorrecciones::definiciones();
        // "objetivo|estado_de" => etiqueta, y los estados disponibles por cada entidad de estado.
        $combinaciones = [];
        $estadosPorEntidad = [];
        foreach ($defs as $objetivo => $def) {
            foreach (array_keys($def['contextos']) as $estadoDe) {
                $combinaciones["{$objetivo}|{$estadoDe}"] = "Corregir {$def['etiqueta']} · según el estado de: {$estadoDe}";
                $estadosPorEntidad[$estadoDe] ??= Estado::where('entidad', $estadoDe)->where('activo', true)->orderBy('nombre')->get();
            }
        }

        return view('puntos_no_retorno.index', [
            'reglas' => PuntoNoRetorno::with(['estado', 'estadoBloqueante'])->orderBy('entidad_objetivo')->orderBy('entidad_estado')->get(),
            'combinaciones' => $combinaciones, 'estadosPorEntidad' => $estadosPorEntidad, 'defs' => $defs,
        ]);
    }

    /**
     * Crea una regla validando que la combinacion, el estado bloqueante y el campo existan y que no
     * este repetida.
     */
    public function store(Request $peticion): RedirectResponse
    {
        $defs = ServicioCorrecciones::definiciones();
        $datos = $peticion->validate([
            'combinacion' => ['required', 'string'],
            'estado_bloqueante_id' => ['required', 'integer', Rule::exists('estados', 'id')],
            'campo' => ['nullable', 'string', 'max:60'],
            'descripcion' => ['required', 'string', 'min:10', 'max:255'],
        ]);

        [$objetivo, $estadoDe] = array_pad(explode('|', $datos['combinacion'], 2), 2, '');
        if (! isset($defs[$objetivo]['contextos'][$estadoDe])) {
            return back()->withErrors(['combinacion' => 'Combinación no válida.'])->withInput();
        }
        $estado = Estado::findOrFail($datos['estado_bloqueante_id']);
        if ($estado->entidad !== $estadoDe) {
            return back()->withErrors(['estado_bloqueante_id' => "El estado elegido no pertenece a «{$estadoDe}»."])->withInput();
        }
        $campo = $datos['campo'] ?: null;
        if ($campo !== null && $campo !== '_estado' && ! isset($defs[$objetivo]['campos'][$campo])) {
            return back()->withErrors(['campo' => 'Ese campo no es corregible.'])->withInput();
        }
        if (PuntoNoRetorno::where(['entidad_objetivo' => $objetivo, 'entidad_estado' => $estadoDe, 'estado_bloqueante_id' => $estado->id, 'campo' => $campo])->exists()) {
            return back()->withErrors(['combinacion' => 'Esa regla ya existe (puede estar desactivada: reactívela).'])->withInput();
        }

        PuntoNoRetorno::create([
            'entidad_objetivo' => $objetivo, 'entidad_estado' => $estadoDe, 'estado_bloqueante_id' => $estado->id,
            'campo' => $campo, 'descripcion' => $datos['descripcion'], 'estado_id' => Estado::idDe('punto_no_retorno', 'activo'),
        ]);

        return back()->with('ok', 'Punto de no retorno creado.');
    }

    /** Activa o desactiva una regla con motivo (nunca se borra). */
    public function cambiarEstado(Request $peticion, PuntoNoRetorno $punto): RedirectResponse
    {
        $datos = $peticion->validate(['estado' => ['required', Rule::in(['activo', 'inactivo'])], 'motivo' => ['required', 'string', 'max:255']]);
        $punto->cambiarEstado($datos['estado'], $datos['motivo']);

        return back()->with('ok', 'Regla ' . ($datos['estado'] === 'activo' ? 'activada' : 'desactivada') . '.');
    }
}
