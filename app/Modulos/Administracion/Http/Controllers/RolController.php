<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Modelos\Permiso;
use App\Modulos\Administracion\Modelos\Rol;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * ABM de roles y de los permisos de cada rol. No hay "eliminar": un rol se desactiva (con motivo) y quitar un
 * permiso pone su asignacion en 'inactivo'. Reglas de seguridad:
 *  - El rol `administrador` es del sistema: no se desactiva ni se le quitan permisos.
 *  - El codigo de un rol no cambia despues de creado (lo usan los seeders y las pruebas).
 *  - Nadie puede dar un permiso que el mismo no tiene (evita escalar privilegios con `asignar_permisos`).
 *  - Nadie puede dejarse sin la capacidad de administrar roles ni desactivar un rol que el mismo usa.
 */
class RolController extends Controller
{
    private const PERMISO_ASIGNAR = 'administracion.roles.asignar_permisos';

    public function index(): View
    {
        $vigente = Estado::idDe('asignacion', 'activo');
        $roles = Rol::with(['estado', 'permisos' => fn ($q) => $q->wherePivot('estado_id', $vigente)])->orderBy('nombre')->get();

        // Cantidad de usuarios con el rol vigente (una sola consulta).
        $usuariosPorRol = DB::table('usuario_rol')->where('estado_id', $vigente)
            ->select('rol_id', DB::raw('count(*) as n'))->groupBy('rol_id')->pluck('n', 'rol_id');

        return view('roles.index', compact('roles', 'usuariosPorRol'));
    }

    public function create(): View
    {
        return view('roles.formulario', ['rol' => new Rol(), 'modulos' => collect(), 'marcados' => []]);
    }

    public function store(Request $peticion): RedirectResponse
    {
        $peticion->merge(['codigo' => mb_strtolower(trim((string) $peticion->input('codigo')))]);
        $datos = $peticion->validate([
            'codigo' => ['required', 'regex:/^[a-z][a-z0-9_]{2,39}$/', 'unique:roles,codigo'],
            'nombre' => ['required', 'string', 'max:80'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'ambito' => ['required', Rule::in(['interno', 'cliente'])],   // no se cambia despues de crear el rol
        ], ['codigo.regex' => 'El código usa minúsculas, números y guion bajo (3 a 40 caracteres, empieza con letra).']);

        $rol = Rol::create($datos + ['estado_id' => Estado::idDe('rol', 'activo')]);

        return redirect()->route('roles.edit', $rol)->with('ok', 'Rol creado. Ahora asígnele sus permisos.');
    }

    public function edit(Rol $rol): View
    {
        $vigente = Estado::idDe('asignacion', 'activo');
        $marcados = $rol->permisos()->wherePivot('estado_id', $vigente)->pluck('permisos.codigo')->all();
        $modulos = Permiso::conEstado('activo')->with('modulo')->orderBy('codigo')->get()->groupBy(fn ($p) => $p->modulo->nombre);

        return view('roles.formulario', compact('rol', 'modulos', 'marcados'));
    }

    /** Cambia nombre y descripcion (el codigo no se toca). */
    public function update(Request $peticion, Rol $rol): RedirectResponse
    {
        $datos = $peticion->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);
        $rol->fill($datos)->save();

        return back()->with('ok', 'Rol actualizado.');
    }

    /** Deja al rol con EXACTAMENTE los permisos marcados (otorga los nuevos y pasa a 'inactivo' los desmarcados). */
    public function permisos(Request $peticion, Rol $rol): RedirectResponse
    {
        $datos = $peticion->validate(['permisos' => ['array'], 'permisos.*' => ['string', Rule::exists('permisos', 'codigo')]]);
        $marcados = $datos['permisos'] ?? [];
        $actor = $peticion->user();

        if ($rol->esProtegido()) {
            return back()->withErrors(['permisos' => 'El rol administrador es del sistema: sus permisos no se modifican.']);
        }

        $vigente = Estado::idDe('asignacion', 'activo');
        $actuales = $rol->permisos()->wherePivot('estado_id', $vigente)->pluck('permisos.codigo')->all();
        $nuevos = array_diff($marcados, $actuales);

        // Rol de cliente: solo permisos externos.
        if ($rol->ambito === 'cliente') {
            $internos = Permiso::whereIn('codigo', $marcados)->where('externo', false)->pluck('codigo')->all();
            if ($internos) {
                return back()->withErrors(['permisos' => 'Un rol de cliente no admite permisos internos: ' . implode(', ', $internos)]);
            }
        }
        // Escalada de privilegios: solo se puede dar lo que uno mismo tiene.
        $noPropios = array_values(array_filter($nuevos, fn ($c) => ! $actor->tienePermiso($c)));
        if ($noPropios) {
            return back()->withErrors(['permisos' => 'No puede otorgar permisos que usted no tiene: ' . implode(', ', $noPropios)]);
        }
        // Auto-bloqueo: no quitar la capacidad de administrar permisos a un rol que el propio usuario usa.
        if ($actor->roles()->wherePivot('estado_id', $vigente)->where('roles.id', $rol->id)->exists() && ! in_array(self::PERMISO_ASIGNAR, $marcados, true)) {
            return back()->withErrors(['permisos' => 'No puede quitar «' . self::PERMISO_ASIGNAR . '» a un rol que usted mismo usa.']);
        }

        DB::transaction(function () use ($rol, $marcados) {
            foreach (Permiso::conEstado('activo')->get() as $permiso) {
                in_array($permiso->codigo, $marcados, true) ? $rol->otorgarPermiso($permiso) : $rol->retirarPermiso($permiso);
            }
        });

        return back()->with('ok', 'Permisos actualizados.');
    }

    /** Activa o desactiva el rol con motivo. Un rol inactivo deja de dar sus permisos a todos los usuarios. */
    public function cambiarEstado(Request $peticion, Rol $rol): RedirectResponse
    {
        $datos = $peticion->validate(['estado' => ['required', Rule::in(['activo', 'inactivo'])], 'motivo' => ['required', 'string', 'max:255']]);

        if ($datos['estado'] === 'inactivo') {
            if ($rol->esProtegido()) {
                return back()->withErrors(['estado' => 'El rol administrador es del sistema y no se desactiva.']);
            }
            $vigente = Estado::idDe('asignacion', 'activo');
            if ($peticion->user()->roles()->wherePivot('estado_id', $vigente)->where('roles.id', $rol->id)->exists()) {
                return back()->withErrors(['estado' => 'No puede desactivar un rol que usted mismo usa.']);
            }
        }
        $rol->cambiarEstado($datos['estado'], $datos['motivo']);

        return redirect()->route('roles.index')->with('ok', 'Estado del rol actualizado.');
    }
}
