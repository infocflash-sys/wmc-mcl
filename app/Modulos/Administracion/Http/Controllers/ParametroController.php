<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Modelos\Parametro;
use App\Nucleo\Auditoria\RegistroAuditoria;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Parametros de configuracion editables. Cada cambio exige motivo y queda auditado (valor anterior y nuevo).
 * El valor se valida contra el tipo y el rango del parametro, asi nadie puede cargar, por ejemplo, 0 intentos de ingreso.
 */
class ParametroController extends Controller
{
    public function index(): View
    {
        $parametros = Parametro::with('estado')->orderBy('modulo')->orderBy('nombre')->get()->groupBy('modulo');

        // Ultimos cambios de cada parametro (para mostrar quien lo toco y por que).
        $ids = $parametros->flatten()->pluck('id');
        $historial = RegistroAuditoria::where('entidad', 'parametros')->whereIn('entidad_id', $ids)->where('evento', 'modificar')
            ->latest('id')->limit(300)->get()->groupBy('entidad_id');

        return view('parametros.index', compact('parametros', 'historial'));
    }

    public function update(Request $peticion, Parametro $parametro): RedirectResponse
    {
        $datos = $peticion->validate([
            'valor' => $parametro->reglasDeValor(),
            'motivo' => ['required', 'string', 'max:255'],
        ]);
        $this->guardar($parametro, (string) $datos['valor'], $datos['motivo']);

        return back()->with('ok', "«{$parametro->nombre}» actualizado.");
    }

    /** Vuelve al valor por defecto. */
    public function restaurar(Request $peticion, Parametro $parametro): RedirectResponse
    {
        $datos = $peticion->validate(['motivo' => ['required', 'string', 'max:255']]);
        $this->guardar($parametro, $parametro->valor_defecto, $datos['motivo']);

        return back()->with('ok', "«{$parametro->nombre}» vuelve a su valor por defecto.");
    }

    /** Activa/desactiva (inactivo = rige el valor por defecto sin perder el valor cargado). */
    public function cambiarEstado(Request $peticion, Parametro $parametro): RedirectResponse
    {
        $datos = $peticion->validate(['estado' => ['required', Rule::in(['activo', 'inactivo'])], 'motivo' => ['required', 'string', 'max:255']]);
        $parametro->cambiarEstado($datos['estado'], $datos['motivo']);

        return back()->with('ok', 'Estado del parámetro actualizado.');
    }

    private function guardar(Parametro $parametro, string $valor, string $motivo): void
    {
        $parametro->valor = $valor;
        $parametro->conMotivoAuditoria($motivo)->save();
    }
}
