<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Nucleo\Auditoria\ServicioAuditoria;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * ABM del catalogo de estados y de la maquina de estados (transiciones permitidas), por tipo de elemento ("entidad").
 * Nada se borra: un estado o una transicion se DESACTIVAN. Reglas que evitan dejar el sistema trabado:
 *  - Los estados "de sistema" (los usa el codigo) se renombran pero no se desactivan; el codigo de un estado no cambia.
 *  - No se desactiva un estado con elementos adentro ni con transiciones activas (primero se las desactiva).
 *  - No se crean transiciones en una entidad de estado libre (pasaria a bloquear todo lo no declarado): eso lo hace un modulo.
 *  - No se desactiva la ultima transicion de una entidad ni la unica salida de un estado ocupado que no sea final.
 *  - Desde un estado final no salen transiciones.
 */
class EstadoController extends Controller
{
    public function index(): View
    {
        $entidades = Estado::query()->select('entidad', DB::raw('count(*) as estados'), DB::raw('sum(activo) as activos'))
            ->groupBy('entidad')->orderBy('entidad')->get();
        $transiciones = DB::table('estado_transiciones')->where('activa', true)->select('entidad', DB::raw('count(*) as n'))->groupBy('entidad')->pluck('n', 'entidad');

        return view('estados.index', compact('entidades', 'transiciones'));
    }

    public function show(string $entidad): View
    {
        $estados = $this->estadosDe($entidad);
        $usos = $this->usosPorEstado();
        $transiciones = DB::table('estado_transiciones as t')
            ->join('estados as o', 'o.id', '=', 't.estado_origen_id')
            ->join('estados as d', 'd.id', '=', 't.estado_destino_id')
            ->where('t.entidad', $entidad)->orderBy('o.nombre')->orderBy('d.nombre')
            ->select('t.id', 't.requiere_motivo', 't.activa', 'o.nombre as origen', 'd.nombre as destino')->get();

        return view('estados.show', ['entidad' => $entidad, 'estados' => $estados, 'usos' => $usos, 'transiciones' => $transiciones, 'esLibre' => $transiciones->isEmpty()]);
    }

    public function store(Request $peticion, string $entidad): RedirectResponse
    {
        $this->estadosDe($entidad);   // 404 si la entidad no existe
        $peticion->merge(['codigo' => mb_strtolower(trim((string) $peticion->input('codigo')))]);
        $datos = $peticion->validate([
            'codigo' => ['required', 'regex:/^[a-z][a-z0-9_]{1,39}$/'],
            'nombre' => ['required', 'string', 'max:80'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'es_final' => ['nullable', 'boolean'],
        ], ['codigo.regex' => 'El código usa minúsculas, números y guion bajo (2 a 40 caracteres, empieza con letra).']);

        if (Estado::where('entidad', $entidad)->where('codigo', $datos['codigo'])->exists()) {
            return back()->withErrors(['codigo' => 'Ya existe un estado con ese código en esta entidad.'])->withInput();
        }
        $estado = new Estado([
            'entidad' => $entidad, 'codigo' => $datos['codigo'], 'nombre' => $datos['nombre'], 'descripcion' => $datos['descripcion'] ?? null,
            'es_final' => $peticion->boolean('es_final'), 'es_sistema' => false, 'activo' => true,
        ]);
        $estado->forceFill(['creado_por_id' => Auth::id(), 'actualizado_por_id' => Auth::id()])->save();   // quien lo creo
        ServicioAuditoria::registrar('estado_creado', 'estados', $estado->id, null, $estado->only(['entidad', 'codigo', 'nombre', 'es_final']));

        return back()->with('ok', 'Estado creado. Para usarlo, agréguele transiciones.');
    }

    public function update(Request $peticion, string $entidad, int $estado): RedirectResponse
    {
        $e = $this->estadoDe($entidad, $estado);
        $datos = $peticion->validate(['nombre' => ['required', 'string', 'max:80'], 'descripcion' => ['nullable', 'string', 'max:255']]);
        $antes = $e->only(['nombre', 'descripcion', 'es_final']);

        $e->fill($datos);
        if (! $e->es_sistema && $peticion->has('es_final_presente')) {      // "es final" solo se cambia en estados propios
            if ($peticion->boolean('es_final') && DB::table('estado_transiciones')->where('estado_origen_id', $e->id)->where('activa', true)->exists()) {
                return back()->withErrors(['es_final' => 'Un estado con transiciones de salida activas no puede ser final.']);
            }
            $e->es_final = $peticion->boolean('es_final');
        }
        $e->actualizado_por_id = Auth::id();
        $e->save();
        ServicioAuditoria::registrar('estado_modificado', 'estados', $e->id, $antes, $e->only(['nombre', 'descripcion', 'es_final']));

        return back()->with('ok', 'Estado actualizado.');
    }

    public function cambiarActivo(Request $peticion, string $entidad, int $estado): RedirectResponse
    {
        $e = $this->estadoDe($entidad, $estado);
        $datos = $peticion->validate(['activo' => ['required', 'boolean'], 'motivo' => ['required', 'string', 'max:255']]);
        $activo = (bool) $datos['activo'];

        if (! $activo) {
            if ($e->es_sistema) {
                return back()->withErrors(['activo' => 'Es un estado de sistema (lo usa el programa): se puede renombrar pero no desactivar.']);
            }
            $enUso = $this->usosPorEstado()[$e->id] ?? 0;
            if ($enUso > 0) {
                return back()->withErrors(['activo' => "Hay {$enUso} elemento(s) en este estado: muévalos a otro antes de desactivarlo."]);
            }
            if (DB::table('estado_transiciones')->where('activa', true)->where(fn ($q) => $q->where('estado_origen_id', $e->id)->orWhere('estado_destino_id', $e->id))->exists()) {
                return back()->withErrors(['activo' => 'El estado tiene transiciones activas: desactívelas primero.']);
            }
        }
        $e->activo = $activo;
        $e->actualizado_por_id = Auth::id();
        $e->save();
        ServicioAuditoria::registrar($activo ? 'estado_activado' : 'estado_desactivado', 'estados', $e->id, null, ['codigo' => $e->codigo], $datos['motivo']);

        return back()->with('ok', $activo ? 'Estado activado.' : 'Estado desactivado.');
    }

    public function crearTransicion(Request $peticion, string $entidad): RedirectResponse
    {
        $this->estadosDe($entidad);
        $datos = $peticion->validate(['origen_id' => ['required', 'integer'], 'destino_id' => ['required', 'integer', 'different:origen_id'], 'requiere_motivo' => ['nullable', 'boolean']]);
        $origen = $this->estadoDe($entidad, (int) $datos['origen_id']);
        $destino = $this->estadoDe($entidad, (int) $datos['destino_id']);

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

    /** accion: activar | desactivar | motivo_si | motivo_no. */
    public function cambiarTransicion(Request $peticion, string $entidad, int $transicion): RedirectResponse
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
            if (! $otraSalida && ! $origen->es_final && ($this->usosPorEstado()[$origen->id] ?? 0) > 0) {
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

    // --- Ayudas ---

    private function estadosDe(string $entidad)
    {
        $estados = Estado::where('entidad', $entidad)->orderBy('nombre')->get();

        return $estados->isEmpty() ? abort(404) : $estados;
    }

    private function estadoDe(string $entidad, int $id): Estado
    {
        return Estado::where('entidad', $entidad)->where('id', $id)->first() ?? abort(404);
    }

    /** Cantidad de elementos que hay hoy en cada estado, sumando todas las tablas con `estado_id` (una consulta por tabla). */
    private function usosPorEstado(): array
    {
        $tablas = DB::table('information_schema.COLUMNS')->whereRaw('TABLE_SCHEMA = DATABASE()')->where('COLUMN_NAME', 'estado_id')->pluck('TABLE_NAME');
        $usos = [];
        foreach ($tablas as $tabla) {
            foreach (DB::table($tabla)->select('estado_id', DB::raw('count(*) as n'))->groupBy('estado_id')->pluck('n', 'estado_id') as $id => $n) {
                $usos[$id] = ($usos[$id] ?? 0) + $n;
            }
        }

        return $usos;
    }
}
