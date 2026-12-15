<?php

namespace App\Modulos\Administracion\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Nucleo\Auditoria\ServicioAuditoria;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Seguridad\ReglaClaveSegura;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Gestion de usuarios. No existe la accion "eliminar": solo cambiar de estado.
 */
class UsuarioController extends Controller
{
    public function index(): View
    {
        $usuarios = Usuario::with('estado')->orderBy('nombre')->paginate(30);

        return view('usuarios.index', compact('usuarios'));
    }

    public function create(): View
    {
        return view('usuarios.formulario', ['usuario' => new Usuario(), 'roles' => $this->rolesActivos(), 'rolesDelUsuario' => []]);
    }

    public function store(Request $peticion): RedirectResponse
    {
        $peticion->merge(['email' => mb_strtolower(trim((string) $peticion->input('email')))]);   // correo siempre en minusculas
        $datos = $peticion->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:usuarios,email'],
            'clave' => ['required', 'string', 'min:10', new ReglaClaveSegura($peticion->input('email'))],
            'cliente_id' => ['nullable', 'integer', 'exists:clientes,id'],   // solo al crear: un usuario externo es de UN cliente y no cambia
            'roles' => ['array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        if ($error = $this->incoherenciaDeAmbito($datos['cliente_id'] ?? null, $datos['roles'] ?? [])) {
            return back()->withErrors(['roles' => $error])->withInput();
        }

        $usuario = Usuario::create([
            'cliente_id' => $datos['cliente_id'] ?? null,
            'nombre' => $datos['nombre'],
            'email' => $datos['email'],
            'clave' => $datos['clave'],
            'debe_cambiar_clave' => true,          // la clave inicial la conoce el admin: debe cambiarla al ingresar
            'estado_id' => Estado::idDe('usuario', 'activo'),
        ]);
        $this->sincronizarRoles($usuario, $datos['roles'] ?? []);

        return redirect()->route('usuarios.index')->with('ok', 'Usuario creado.');
    }

    public function edit(Usuario $usuario): View
    {
        $rolesDelUsuario = $usuario->roles()
            ->wherePivot('estado_id', Estado::idDe('asignacion', 'activo'))
            ->pluck('roles.id')->all();

        return view('usuarios.formulario', ['usuario' => $usuario, 'roles' => $this->rolesActivos(), 'rolesDelUsuario' => $rolesDelUsuario]);
    }

    public function update(Request $peticion, Usuario $usuario): RedirectResponse
    {
        $peticion->merge(['email' => mb_strtolower(trim((string) $peticion->input('email')))]);   // correo siempre en minusculas
        $datos = $peticion->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('usuarios', 'email')->ignore($usuario->id)],
            'roles' => ['array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        if ($error = $this->incoherenciaDeAmbito($usuario->cliente_id, $datos['roles'] ?? [])) {
            return back()->withErrors(['roles' => $error])->withInput();
        }

        // Un usuario no puede dejarse a si mismo sin ningun rol (se quedaria sin acceso).
        if ($usuario->is($peticion->user()) && empty($datos['roles'])) {
            return back()->withErrors(['roles' => 'No puede quitarse todos sus propios roles.'])->withInput();
        }

        $usuario->fill(['nombre' => $datos['nombre'], 'email' => $datos['email']]);
        $usuario->save();

        $this->sincronizarRoles($usuario, $datos['roles'] ?? []);

        return redirect()->route('usuarios.index')->with('ok', 'Usuario actualizado.');
    }

    /** Cambia el estado (activo / inactivo / bloqueado) exigiendo un motivo. Es la "baja" del sistema. */
    public function cambiarEstado(Request $peticion, Usuario $usuario): RedirectResponse
    {
        $peticion->merge(['email' => mb_strtolower(trim((string) $peticion->input('email')))]);   // correo siempre en minusculas
        $datos = $peticion->validate([
            'estado' => ['required', Rule::in(['activo', 'inactivo', 'bloqueado'])],
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        // Evita el error tipico de dejarse fuera del sistema.
        if ($usuario->is($peticion->user()) && $datos['estado'] !== 'activo') {
            return back()->withErrors(['estado' => 'No puede desactivar su propio usuario.']);
        }

        $usuario->cambiarEstado($datos['estado'], $datos['motivo']);

        return redirect()->route('usuarios.index')->with('ok', 'Estado actualizado.');
    }

    /** Reset por el admin: genera una clave temporal (se muestra una sola vez) y obliga a cambiarla. */
    public function resetearClave(Request $peticion, Usuario $usuario): RedirectResponse
    {
        $peticion->validate(['motivo' => ['required', 'string', 'max:255']]);
        $temporal = Str::password(14, symbols: false);
        $usuario->fill(['clave' => $temporal])->forceFill(['debe_cambiar_clave' => true, 'intentos_fallidos' => 0])->save();
        ServicioAuditoria::registrar('reset_clave', 'usuarios', $usuario->id, null, ['motivo' => $peticion->input('motivo')]);

        return redirect()->route('usuarios.index')->with('ok', "Clave temporal de {$usuario->email}: {$temporal} (se muestra una sola vez; deberá cambiarla al ingresar).");
    }

    /** Mensaje de error si los roles elegidos no coinciden con el ambito del usuario (externo/interno), o null si estan bien. */
    private function incoherenciaDeAmbito(?int $clienteId, array $idsRoles): ?string
    {
        $ambitos = Rol::whereIn('id', $idsRoles)->pluck('ambito')->unique()->all();
        if ($clienteId !== null) {
            if ($ambitos === []) {
                return 'Un usuario de cliente necesita al menos un rol de cliente.';
            }
            if ($ambitos !== ['cliente']) {
                return 'Un usuario de cliente solo puede tener roles de ámbito cliente.';
            }
        } elseif (in_array('cliente', $ambitos, true)) {
            return 'Los roles de ámbito cliente son solo para usuarios de un cliente (elija el cliente).';
        }

        return null;
    }

    /** Roles que se pueden asignar (solo los activos). */
    private function rolesActivos()
    {
        return Rol::conEstado('activo')->orderBy('nombre')->get();
    }

    /** Deja al usuario con exactamente los roles marcados: asigna los nuevos y pone 'inactivo' los desmarcados. */
    private function sincronizarRoles(Usuario $usuario, array $idsMarcados): void
    {
        foreach (Rol::all() as $rol) {
            in_array($rol->id, array_map('intval', $idsMarcados), true)
                ? $usuario->asignarRol($rol)
                : $usuario->quitarRol($rol);
        }
    }
}
