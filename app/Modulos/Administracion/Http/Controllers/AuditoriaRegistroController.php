<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Nucleo\Auditoria\RegistroAuditoria;
use App\Nucleo\Correcciones\Correccion;
use App\Nucleo\Correcciones\ServicioCorrecciones;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * FICHA DE AUDITORIA POR REGISTRO: toda la vida de un elemento (alta, cada modificacion con su antes/despues campo por
 * campo, cambios de estado con motivo, correcciones) en una sola linea de tiempo. Desde aca se puede REVERTIR una
 * correccion cuando es seguro (ver ServicioCorrecciones::revertir): nadie cambio el dato despues, no hay punto de no
 * retorno de por medio y las reglas del negocio siguen valiendo. La reversion es una correccion nueva, nunca una edicion
 * del libro. Solo lectura salvo la reversion (que exige el permiso de corregir de la entidad).
 */
class AuditoriaRegistroController extends Controller
{
    /**
     * Toda la vida de un registro: linea de tiempo con el antes/despues de cada cambio y, si la
     * entidad es corregible, su libro de correcciones con el boton de revertir.
     */
    public function show(Request $peticion, string $tabla, int $id): View
    {
        $eventos = RegistroAuditoria::query()
            ->leftJoin('usuarios', 'usuarios.id', '=', 'auditoria_movimientos.usuario_id')
            ->select('auditoria_movimientos.*', 'usuarios.nombre as usuario_nombre', 'usuarios.email as usuario_email')
            ->where('auditoria_movimientos.entidad', $tabla)->where('auditoria_movimientos.entidad_id', $id)
            ->orderByDesc('auditoria_movimientos.id')->limit(300)->get();

        // Si la tabla es de una entidad corregible, tambien su libro de correcciones y que se puede revertir.
        $entidad = null;
        $def = null;
        foreach (ServicioCorrecciones::definiciones() as $nombre => $d) {
            if ((new $d['modelo']())->getTable() === $tabla) {
                $entidad = $nombre;
                $def = $d;
            }
        }
        $correcciones = $entidad ? Correccion::with('usuario')->where('entidad', $entidad)->where('registro_id', $id)->orderByDesc('id')->get() : collect();
        $revertibles = [];
        foreach ($correcciones as $c) {
            $revertibles[$c->id] = $this->puedeRevertir($peticion, $c, $def) ? ServicioCorrecciones::motivoNoRevertible($c) : 'Sin permiso para corregir esta entidad.';
        }

        return view('auditoria.registro', compact('tabla', 'id', 'eventos', 'entidad', 'def', 'correcciones', 'revertibles'));
    }

    /**
     * Revierte una correccion (exige el permiso de corregir o forzar de la entidad y un motivo de 10 a
     * 450 caracteres). Si no es seguro revertir, vuelve con la razon.
     */
    public function revertir(Request $peticion, int $correccion): RedirectResponse
    {
        $c = Correccion::findOrFail($correccion);
        $def = ServicioCorrecciones::definicion($c->entidad);
        abort_unless($this->puedeRevertir($peticion, $c, $def), 403);
        $datos = $peticion->validate(['motivo' => ['required', 'string', 'min:10', 'max:450']]);

        try {
            ServicioCorrecciones::revertir($c->id, $datos['motivo']);
        } catch (OperacionNoPermitida $e) {
            return back()->withErrors(['reversion' => $e->getMessage()]);
        }

        return back()->with('ok', 'Corrección revertida. Quedó registrada como una corrección nueva.');
    }

    private function puedeRevertir(Request $peticion, Correccion $c, array $def): bool
    {
        return $peticion->user()->tienePermiso($c->campo === '_estado' ? $def['permiso_forzar'] : $def['permiso_corregir']);
    }
}
