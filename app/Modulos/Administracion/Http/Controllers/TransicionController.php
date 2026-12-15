<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Servicios\CatalogoEstados;
use App\Nucleo\Auditoria\ServicioAuditoria;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * ABM de las TRANSICIONES permitidas entre estados (la maquina de estados). El catalogo de estados lo administra EstadoController.
 * Nada se borra: una transicion se desactiva. Reglas que evitan dejar el sistema trabado:
 *  - No se crean transiciones en una entidad de estado libre (pasaria a bloquear todo lo no declarado): eso lo hace un modulo.
 *  - Desde un estado final no salen transiciones; solo se unen estados activos.
 *  - No se desactiva la ultima transicion de una entidad ni la unica salida de un estado ocupado que no sea final.
 */
class TransicionController extends Controller
{
    /** Habilita una transicion origen → destino (si existia desactivada, la reactiva) y deja en la propia fila quien la habilito. */
    public function crear(Request $peticion, string $entidad): RedirectResponse
    {
        CatalogoEstados::deEntidad($entidad);
        $datos = $peticion->validate(['origen_id' => ['required', 'integer'], 'destino_id' => ['required', 'integer', 'different:origen_id'], 'requiere_motivo' => ['nullable', 'boolean']]);
        $origen = CatalogoEstados::estado($entidad, (int) $datos['origen_id']);
        $destino = CatalogoEstados::estado($entidad, (int) $datos['destino_id']);

        if (! DB::table('estado_transiciones')->where('entidad', $entidad)->exists()) {
            return back()->withErrors(['origen_id' => 'Esta entidad tiene estado libre (sin máquina de estados). Declararle transiciones bloquearía todo lo no declarado: lo define el módulo que la usa.']);
        }
        if (! $origen->activo || ! $destino->activo) {
            return back()->withErrors(['origen_id' => 'Solo se pueden unir estados activos.']);
        }
        if ($origen->es_final) {
            return back()->withErrors(['origen_id' => 'Desde un estado final no pueden salir transiciones.']);
        }

        $existente = DB::table('estado_transiciones')->where('estado_origen_id', $origen->id)->where('estado_destino_id', $destino->id)->first();
        $motivo = $peticion->boolean('requiere_motivo');
        if ($existente) {
            DB::table('estado_transiciones')->where('id', $existente->id)->update(['activa' => true, 'requiere_motivo' => $motivo, 'updated_at' => now(), 'actualizado_por_id' => Auth::id()]);
            $id = $existente->id;
        } else {
            $id = DB::table('estado_transiciones')->insertGetId(['entidad' => $entidad, 'estado_origen_id' => $origen->id, 'estado_destino_id' => $destino->id,
                'requiere_motivo' => $motivo, 'activa' => true, 'created_at' => now(), 'updated_at' => now(),
                'creado_por_id' => Auth::id(), 'actualizado_por_id' => Auth::id()]);
        }
        ServicioAuditoria::registrar('transicion_habilitada', 'estado_transiciones', $id, null, ['entidad' => $entidad, 'de' => $origen->codigo, 'a' => $destino->codigo, 'requiere_motivo' => $motivo]);

        return back()->with('ok', 'Transición habilitada.');
    }

    /** Cambia una transicion con motivo. accion: activar | desactivar | motivo_si | motivo_no. */
    public function cambiar(Request $peticion, string $entidad, int $transicion): RedirectResponse
    {
        $t = DB::table('estado_transiciones')->where('id', $transicion)->where('entidad', $entidad)->first() ?? abort(404);
        $datos = $peticion->validate(['accion' => ['required', 'in:activar,desactivar,motivo_si,motivo_no'], 'motivo' => ['required', 'string', 'max:255']]);

        if ($datos['accion'] === 'desactivar') {
            $quedan = DB::table('estado_transiciones')->where('entidad', $entidad)->where('activa', true)->where('id', '<>', $t->id)->count();
            if ($quedan === 0) {
                return back()->withErrors(['accion' => 'No se puede desactivar la última transición activa de la entidad: dejaría el estado bloqueado para todos.']);
            }
            $origen = Estado::findOrFail($t->estado_origen_id);
            $otraSalida = DB::table('estado_transiciones')->where('estado_origen_id', $origen->id)->where('activa', true)->where('id', '<>', $t->id)->exists();
            if (! $otraSalida && ! $origen->es_final && (CatalogoEstados::usosPorEstado()[$origen->id] ?? 0) > 0) {
                return back()->withErrors(['accion' => "Hay elementos en «{$origen->nombre}» y esta es su única salida: se quedarían sin poder avanzar."]);
            }
        }
        $cambio = match ($datos['accion']) {
            'activar' => ['activa' => true], 'desactivar' => ['activa' => false],
            'motivo_si' => ['requiere_motivo' => true], 'motivo_no' => ['requiere_motivo' => false],
        };
        DB::table('estado_transiciones')->where('id', $t->id)->update($cambio + ['updated_at' => now(), 'actualizado_por_id' => Auth::id()]);
        ServicioAuditoria::registrar('transicion_' . $datos['accion'], 'estado_transiciones', $t->id, ['activa' => (bool) $t->activa, 'requiere_motivo' => (bool) $t->requiere_motivo], $cambio, $datos['motivo']);

        return back()->with('ok', 'Transición actualizada.');
    }
}
