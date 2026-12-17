<?php

namespace App\Nucleo\Http;

use App\Http\Controllers\Controller;
use App\Nucleo\Correcciones\Correccion;
use App\Nucleo\Correcciones\ServicioCorrecciones;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pantalla generica de CORRECCION CONTROLADA para cualquier entidad registrada en config/correcciones.php.
 * El permiso es el que declara cada entidad (corregir datos / forzar estado) y se comprueba aca, no en la ruta.
 * Todo exige motivo de al menos 10 caracteres.
 */
class CorreccionController extends Controller
{
    /**
     * Pantalla de correccion de un registro: campos editables, bloqueos vigentes, forzado de estado e
     * historial de correcciones.
     */
    public function show(Request $peticion, string $entidad, int $id): View
    {
        $def = ServicioCorrecciones::definicion($entidad);
        $puedeCorregir = $peticion->user()->tienePermiso($def['permiso_corregir']);
        $puedeForzar = $peticion->user()->tienePermiso($def['permiso_forzar']);
        abort_unless($puedeCorregir || $puedeForzar, 403);

        $registro = $def['modelo']::findOrFail($id);
        $opciones = [];
        foreach ($def['campos'] as $campo => $cfg) {
            if (isset($cfg['opciones'])) {
                $opciones[$campo] = $cfg['opciones']($registro);
            }
        }

        return view('correcciones.formulario', [
            'entidad' => $entidad, 'def' => $def, 'registro' => $registro, 'resumen' => $def['resumen']($registro),
            'bloqueos' => ServicioCorrecciones::bloqueos($registro, $entidad, null),
            'opciones' => $opciones, 'puedeCorregir' => $puedeCorregir, 'puedeForzar' => $puedeForzar,
            'estados' => Estado::where('entidad', $registro->entidadDeEstados())->where('activo', true)->where('id', '<>', $registro->estado_id)->orderBy('nombre')->get(),
            'historial' => Correccion::with('usuario')->where('entidad', $entidad)->where('registro_id', $id)->orderByDesc('id')->limit(50)->get(),
        ]);
    }

    /** Aplica la correccion de campos exigiendo el permiso de la entidad y un motivo de al menos 10 caracteres. */
    public function aplicar(Request $peticion, string $entidad, int $id): RedirectResponse
    {
        $def = ServicioCorrecciones::definicion($entidad);
        abort_unless($peticion->user()->tienePermiso($def['permiso_corregir']), 403);
        $datos = $peticion->validate(['motivo' => ['required', 'string', 'min:10', 'max:500']]);

        try {
            $campos = ServicioCorrecciones::aplicar($entidad, $id, $peticion->only(array_keys($def['campos'])), $datos['motivo']);
        } catch (OperacionNoPermitida $e) {
            return back()->withErrors(['correccion' => $e->getMessage()])->withInput();
        }

        return back()->with('ok', 'Corrección aplicada (' . implode(', ', array_map(fn ($c) => $def['campos'][$c]['etiqueta'], $campos)) . ').');
    }

    /** Re-sube un documento del registro como nueva version (permiso de correccion de la entidad y motivo obligatorio). */
    public function documento(Request $peticion, string $entidad, int $id): RedirectResponse
    {
        $def = ServicioCorrecciones::definicion($entidad);
        abort_unless($peticion->user()->tienePermiso($def['permiso_corregir']), 403);
        $datos = $peticion->validate(['tipo' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_]+$/'], 'archivo' => ['required', 'file', 'max:20480'], 'motivo' => ['required', 'string', 'min:10', 'max:500']]);

        try {
            ServicioCorrecciones::reemplazarDocumento($entidad, $id, $datos['tipo'], $peticion->file('archivo'), $datos['motivo']);
        } catch (OperacionNoPermitida $e) {
            return back()->withErrors(['correccion' => $e->getMessage()]);
        }

        return back()->with('ok', 'Documento reemplazado: queda como nueva versión vigente.');
    }

    /**
     * Fuerza el estado fuera del circuito (permiso propio y motivo obligatorio); respeta los puntos de
     * no retorno.
     */
    public function forzarEstado(Request $peticion, string $entidad, int $id): RedirectResponse
    {
        $def = ServicioCorrecciones::definicion($entidad);
        abort_unless($peticion->user()->tienePermiso($def['permiso_forzar']), 403);
        $datos = $peticion->validate(['estado' => ['required', 'string', 'max:40'], 'motivo' => ['required', 'string', 'min:10', 'max:500']]);

        try {
            ServicioCorrecciones::forzarEstado($entidad, $id, $datos['estado'], $datos['motivo']);
        } catch (OperacionNoPermitida $e) {
            return back()->withErrors(['estado' => $e->getMessage()])->withInput();
        }

        return back()->with('ok', 'Estado forzado. Quedó registrado con su motivo.');
    }
}
