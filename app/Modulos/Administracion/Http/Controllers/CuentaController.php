<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Nucleo\Auditoria\ServicioAuditoria;
use App\Nucleo\Seguridad\ReglaClaveSegura;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/** Cuenta propia: cada usuario cambia su clave (no requiere permisos especiales). */
class CuentaController extends Controller
{
    public function formularioClave(Request $peticion): View
    {
        return view('cuenta.clave', ['obligatorio' => (bool) $peticion->user()->debe_cambiar_clave]);
    }

    /**
     * Cambia la clave propia: exige la actual, valida la politica de claves y que sea distinta, quita
     * la marca de clave temporal y lo audita.
     */
    public function guardarClave(Request $peticion): RedirectResponse
    {
        $usuario = $peticion->user();
        $datos = $peticion->validate([
            'clave_actual' => ['required', 'string'],
            'clave_nueva' => ['required', 'string', 'min:10', 'confirmed', new ReglaClaveSegura($usuario->email)],
        ]);

        if (! Hash::check($datos['clave_actual'], $usuario->clave)) {
            return back()->withErrors(['clave_actual' => 'La clave actual no es correcta.']);
        }
        if (Hash::check($datos['clave_nueva'], $usuario->clave)) {
            return back()->withErrors(['clave_nueva' => 'La clave nueva debe ser distinta de la actual.']);
        }

        $usuario->fill(['clave' => $datos['clave_nueva']])->forceFill(['debe_cambiar_clave' => false, 'clave_cambiada_en' => now()])->save();
        ServicioAuditoria::registrar('cambio_clave', 'usuarios', $usuario->id);

        return redirect()->route('panel')->with('ok', 'Clave actualizada.');
    }
}
