<?php

namespace App\Console\Conciliacion;

use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Modulos\Administracion\Modelos\UsuarioReferencia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * CONCILIACION DE USUARIOS: pasa los usuarios de la referencia (`acceso_usuario_roles`, 73) a `usuarios`, con el rol equivalente SOLO
 * donde la equivalencia es clara (admin, gerente, client/viewer con su cliente). Los demas roles de MCL (super_agent, agent, accounting,
 * av_viewer, vendor_admin, distribuidor) no tienen equivalente confirmado: el usuario se crea BLOQUEADO y sin rol, y su rol original queda
 * en `usuarios_referencia` hasta que el administrador decida. Nunca se copian claves (las de Firebase Auth no se pueden ni se deben
 * copiar): la clave es aleatoria y el administrador fija la definitiva. Idempotente por correo / origen_id.
 */
class ConciliaUsuarios
{
    /** Rol de MCL => rol de esta plataforma, solo donde la equivalencia es directa. */
    private const EQUIVALENTES = ['admin' => 'administrador', 'gerente' => 'gerente', 'client' => 'cliente', 'viewer' => 'cliente'];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Crea los usuarios que faltan y su ficha de referencia. */
    public function ejecutar(): void
    {
        $roles = Rol::pluck('id', 'codigo')->all();
        $hechos = UsuarioReferencia::withoutGlobalScopes()->pluck('id', 'origen_id')->all();
        $clientes = $this->clientesPorOrigen();
        $proveedores = DB::table('transp_proveedor_usuarios')->pluck('proveedor_id', 'id_origen')->all();
        foreach (DB::table('acceso_usuario_roles')->orderBy('id')->get() as $u) {
            if (isset($hechos[$u->id_origen])) {
                $this->ctx->contar('usuarios', 'ya_existian');
                continue;
            }
            $email = mb_strtolower(trim((string) $u->correo));
            if ($email === '' || Usuario::withoutGlobalScopes()->where('email', $email)->exists()) {
                $this->ctx->pendiente('usuario', $u->id_origen, $email === '' ? 'usuario_sin_correo' : 'correo_ya_existe', 'Usuario no migrado.');
                continue;
            }
            $this->crear($u, $email, $roles, $clientes[$u->cliente_id] ?? null, $proveedores[$u->id_origen] ?? null);
        }
    }

    /** Cliente de esta plataforma por el client_id de la referencia: ficha aerea (origen_id) o, si es de almacen, por el nombre. */
    private function clientesPorOrigen(): array
    {
        $mapa = DB::table('clientes')->whereNotNull('origen_id')->pluck('id', 'origen_id')->all();
        $porNombre = DB::table('clientes')->get(['id', 'nombre'])->mapWithKeys(fn ($c) => [mb_strtolower(trim($c->nombre)) => $c->id])->all();
        foreach (DB::table('almacen_clientes')->get(['id_origen', 'nombre']) as $a) {
            $mapa[$a->id_origen] ??= $porNombre[mb_strtolower(trim($a->nombre))] ?? null;
        }

        return array_filter($mapa);
    }

    /** Crea un usuario y su ficha; sin equivalencia clara (o cliente sin resolver) queda bloqueado y sin rol, con la razon anotada. */
    private function crear(object $u, string $email, array $roles, ?int $clienteId, mixed $proveedorId): void
    {
        $equivalente = self::EQUIVALENTES[$u->rol] ?? null;
        $esCliente = $equivalente === 'cliente';
        $nota = null;
        if ($equivalente === null) {
            $nota = "Rol {$u->rol} de MCL sin equivalente confirmado: pendiente de decision.";
        } elseif ($esCliente && ! $clienteId) {
            $nota = 'Cliente de MCL no resuelto en esta plataforma: pendiente de decision.';
        }
        $usuario = Usuario::create([
            'nombre' => mb_substr(trim((string) $u->nombre) ?: $email, 0, 120), 'email' => $email, 'clave' => Str::random(48),
            'cliente_id' => $esCliente ? $clienteId : null, 'debe_cambiar_clave' => true,
            'estado_id' => $this->ctx->estado('usuario', $nota ? 'bloqueado' : 'activo'),
        ]);
        $nota === null && $usuario->asignarRol(Rol::findOrFail($roles[$equivalente]));
        UsuarioReferencia::create(['usuario_id' => $usuario->id, 'rol_origen' => $u->rol, 'modulos' => implode(',', json_decode((string) $u->modulo_acceso, true) ?: []) ?: null,
            'av_rol' => $u->av_rol, 'cliente_origen_id' => $u->cliente_id, 'proveedor_origen_id' => $proveedorId ? (string) $proveedorId : null,
            'debe_cambiar_clave_origen' => false, 'observacion' => $nota, 'estado_id' => $this->ctx->estado('registro_replica', 'activo'), 'origen_id' => $u->id_origen]);
        $this->ctx->contar('usuarios', $nota ? 'creados_bloqueados' : 'creados_activos');
    }
}
