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
use Illuminate\View\View;

/**
 * ABM del CATALOGO DE ESTADOS por tipo de elemento ("entidad"): listar, crear, renombrar y activar/desactivar.
 * Las transiciones entre estados las administra TransicionController.
 * Nada se borra: un estado se DESACTIVA. Reglas que evitan dejar el sistema trabado:
 *  - Los estados "de sistema" (los usa el codigo) se renombran pero no se desactivan; el codigo de un estado no cambia.
 *  - No se desactiva un estado con elementos adentro ni con transiciones activas (primero se las desactiva).
 */
class EstadoController extends Controller
{
    /** Lista los tipos de elemento con la cantidad de estados activos y de transiciones activas. */
    public function index(): View
    {
        $entidades = Estado::query()->select('entidad', DB::raw('count(*) as estados'), DB::raw('sum(activo) as activos'))
            ->groupBy('entidad')->orderBy('entidad')->get();
        $transiciones = DB::table('estado_transiciones')->where('activa', true)->select('entidad', DB::raw('count(*) as n'))->groupBy('entidad')->pluck('n', 'entidad');

        return view('estados.index', compact('entidades', 'transiciones'));
    }

    /** Detalle de un tipo de elemento: sus estados (con cuantos elementos hay en cada uno) y sus transiciones. */
    public function show(string $entidad): View
    {
        $estados = CatalogoEstados::deEntidad($entidad);
        $usos = CatalogoEstados::usosPorEstado();
        $transiciones = DB::table('estado_transiciones as t')
            ->join('estados as o', 'o.id', '=', 't.estado_origen_id')
            ->join('estados as d', 'd.id', '=', 't.estado_destino_id')
            ->where('t.entidad', $entidad)->orderBy('o.nombre')->orderBy('d.nombre')
            ->select('t.id', 't.requiere_motivo', 't.activa', 'o.nombre as origen', 'd.nombre as destino')->get();

        return view('estados.show', ['entidad' => $entidad, 'estados' => $estados, 'usos' => $usos, 'transiciones' => $transiciones, 'esLibre' => $transiciones->isEmpty()]);
    }

    /** Crea un estado propio (nunca "de sistema"). El codigo no se repite dentro del tipo y no se puede cambiar despues. */
    public function store(Request $peticion, string $entidad): RedirectResponse
    {
        CatalogoEstados::deEntidad($entidad);   // 404 si el tipo de elemento no existe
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

    /** Renombra un estado y cambia su descripcion; "es final" solo en estados propios y sin salidas activas. */
    public function update(Request $peticion, string $entidad, int $estado): RedirectResponse
    {
        $e = CatalogoEstados::estado($entidad, $estado);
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

    /** Activa o desactiva un estado con motivo. No se desactiva uno de sistema, con elementos adentro o con transiciones activas. */
    public function cambiarActivo(Request $peticion, string $entidad, int $estado): RedirectResponse
    {
        $e = CatalogoEstados::estado($entidad, $estado);
        $datos = $peticion->validate(['activo' => ['required', 'boolean'], 'motivo' => ['required', 'string', 'max:255']]);
        $activo = (bool) $datos['activo'];

        if (! $activo) {
            if ($e->es_sistema) {
                return back()->withErrors(['activo' => 'Es un estado de sistema (lo usa el programa): se puede renombrar pero no desactivar.']);
            }
            $enUso = CatalogoEstados::usosPorEstado()[$e->id] ?? 0;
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
}
