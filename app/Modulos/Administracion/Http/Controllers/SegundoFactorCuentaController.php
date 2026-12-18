<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Servicios\SegundoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Mi cuenta > Segundo factor: alta con QR y confirmacion, nuevos codigos de respaldo y baja (esta ultima solo si el rol
 * no lo hace obligatorio). Es de la cuenta propia: no requiere permisos especiales.
 */
class SegundoFactorCuentaController extends Controller
{
    /** Estado actual; si no esta activo, prepara el alta y muestra el QR y el secreto para cargarlo a mano. */
    public function mostrar(Request $peticion, SegundoFactor $servicio): View
    {
        $usuario = $peticion->user();
        $activo = $servicio->activo($usuario);
        $datos = ['activo' => $activo, 'obligatorio' => $servicio->requerido($usuario), 'respaldo' => $activo ? $servicio->respaldoDisponible($usuario) : 0, 'codigosNuevos' => session('codigos_respaldo')];
        if (! $activo) {
            $datos['secreto'] = $servicio->prepararAlta($usuario);
            $datos['qr'] = $servicio->qrSvg($usuario);
        }

        return view('cuenta.segundo_factor', $datos);
    }

    /** Confirma el alta con el primer codigo y muestra los codigos de respaldo una sola vez. */
    public function activar(Request $peticion, SegundoFactor $servicio): RedirectResponse
    {
        $datos = $peticion->validate(['codigo' => ['required', 'string', 'max:10']]);
        $codigos = $servicio->confirmar($peticion->user(), $datos['codigo']);
        if ($codigos === null) {
            return back()->withErrors(['codigo' => 'El código no coincide. Revise la hora del teléfono e intente con el siguiente.']);
        }

        return redirect()->route('cuenta.segundo_factor')->with('ok', 'Segundo factor activado.')->with('codigos_respaldo', $codigos);
    }

    /** Genera un juego nuevo de codigos de respaldo (anula los anteriores); pide la clave. */
    public function regenerar(Request $peticion, SegundoFactor $servicio): RedirectResponse
    {
        $usuario = $peticion->user();
        $peticion->validate(['clave_actual' => ['required', 'string']]);
        if (! $servicio->activo($usuario) || ! Hash::check($peticion->input('clave_actual'), $usuario->clave)) {
            return back()->withErrors(['clave_actual' => 'La clave actual no es correcta.']);
        }

        return redirect()->route('cuenta.segundo_factor')->with('codigos_respaldo', $servicio->generarRespaldo($usuario));
    }

    /** Desactiva el segundo factor (clave + codigo vigente). No se permite si el rol lo exige. */
    public function desactivar(Request $peticion, SegundoFactor $servicio): RedirectResponse
    {
        $usuario = $peticion->user();
        if ($servicio->requerido($usuario)) {
            return back()->withErrors(['clave_actual' => 'Su rol exige el segundo factor: no se puede desactivar.']);
        }
        $datos = $peticion->validate(['clave_actual' => ['required', 'string'], 'codigo' => ['required', 'string', 'max:20']]);
        if (! Hash::check($datos['clave_actual'], $usuario->clave) || ! $servicio->verificarIngreso($usuario, $datos['codigo'])) {
            return back()->withErrors(['clave_actual' => 'Clave o código incorrectos.']);
        }
        $servicio->reiniciar($usuario, 'Desactivado por el propio usuario');

        return redirect()->route('cuenta.segundo_factor')->with('ok', 'Segundo factor desactivado.');
    }
}
