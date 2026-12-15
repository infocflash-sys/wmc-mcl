<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Modelos\Numeracion;
use App\Nucleo\Auditoria\ServicioAuditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Numeraciones de documentos. Se puede cambiar el prefijo y la longitud (rigen para los documentos futuros) y
 * ADELANTAR el proximo numero (ej. migrar desde otro sistema). Nunca retroceder: un numero otorgado no se reutiliza.
 */
class NumeracionController extends Controller
{
    public function index(): View
    {
        return view('numeraciones.index', ['numeraciones' => Numeracion::with('estado')->orderBy('nombre')->get()]);
    }

    /**
     * Cambia prefijo y longitud, o adelanta el proximo numero (nunca retrocede). Bloquea la fila para
     * comparar contra el valor real y audita el cambio con su motivo.
     */
    public function update(Request $peticion, Numeracion $numeracion): RedirectResponse
    {
        $datos = $peticion->validate([
            'prefijo' => ['nullable', 'string', 'max:12', 'regex:/^[A-Za-z0-9\-_\/\.]*$/'],
            'longitud' => ['required', 'integer', 'min:1', 'max:15'],
            'siguiente_numero' => ['required', 'integer', 'min:1'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        // Bloquea la fila para comparar contra el valor real (otro usuario puede estar tomando numeros).
        return DB::transaction(function () use ($numeracion, $datos) {
            $actual = Numeracion::whereKey($numeracion->id)->lockForUpdate()->firstOrFail();
            if ((int) $datos['siguiente_numero'] < $actual->siguiente_numero) {
                return back()->withErrors(['siguiente_numero' => "No se puede retroceder: el próximo número ya es {$actual->siguiente_numero}."])->withInput();
            }
            $antes = $actual->only(['prefijo', 'longitud', 'siguiente_numero']);
            $actual->prefijo = (string) ($datos['prefijo'] ?? '');
            $actual->longitud = (int) $datos['longitud'];
            $actual->siguiente_numero = (int) $datos['siguiente_numero'];
            $actual->conMotivoAuditoria($datos['motivo'])->save();
            ServicioAuditoria::registrar('numeracion_modificada', 'numeraciones', $actual->id, $antes, $actual->only(['prefijo', 'longitud', 'siguiente_numero']), $datos['motivo']);

            return back()->with('ok', 'Numeración actualizada.');
        });
    }
}
