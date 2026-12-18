<?php

namespace App\Modulos\Administracion\Modelos;

use App\Nucleo\Auditoria\ServicioAuditoria;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Concerns\SinBorrado;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * Usuario que ingresa al sistema. Estados: activo, inactivo, bloqueado.
 * Solo un usuario 'activo' puede iniciar sesion. Nunca se borra: se desactiva.
 */
class Usuario extends Authenticatable
{
    use Auditable, SinBorrado;

    protected $table = 'usuarios';
    protected string $entidadEstados = 'usuario';

    protected $fillable = ['nombre', 'email', 'clave', 'estado_id', 'cliente_id', 'ultimo_acceso_en', 'debe_cambiar_clave', 'clave_cambiada_en', 'intentos_fallidos'];
    protected $hidden = ['clave', 'recordar_token', 'totp_secreto'];

    /** Campos que no se escriben en la auditoria (se anota '[modificado]'). */
    protected array $auditoriaEnmascarar = ['clave', 'totp_secreto'];

    /** Cambios que no merecen un renglon de auditoria (ruido de cada ingreso). */
    protected array $auditoriaIgnorar = ['ultimo_acceso_en', 'recordar_token', 'intentos_fallidos', 'totp_ultimo_paso'];

    /** Permisos efectivos ya calculados en esta peticion. */
    private ?array $permisosCache = null;

    protected function casts(): array
    {
        return [
            'clave' => 'hashed',             // se guarda siempre con hash
            'ultimo_acceso_en' => 'datetime',
            'clave_cambiada_en' => 'datetime',
            'debe_cambiar_clave' => 'boolean',
            'totp_secreto' => 'encrypted',       // el secreto del segundo factor se guarda cifrado
            'totp_confirmado_en' => 'datetime',
        ];
    }

    /** El correo se guarda siempre en minusculas y sin espacios (evita duplicados por mayusculas). */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $valor) => mb_strtolower(trim($valor)));
    }

    // --- Adaptacion de la autenticacion de Laravel a nombres en español ---

    /** La columna de la clave se llama `clave` (no `password`). */
    public function getAuthPasswordName(): string
    {
        return 'clave';
    }

    /** La columna del token "recordarme" se llama `recordar_token`. */
    public function getRememberTokenName(): string
    {
        return 'recordar_token';
    }

    /** Cliente al que pertenece un usuario EXTERNO (null = personal interno). Un usuario externo pertenece a uno solo. */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(\App\Modulos\Maestros\Modelos\Cliente::class, 'cliente_id')->withoutGlobalScopes();
    }

    /** true si es un usuario de cliente: solo ve y trabaja con la informacion de su propio cliente. */
    public function esExterno(): bool
    {
        return $this->cliente_id !== null;
    }

    // --- Roles y permisos ---

    /** Todas las asignaciones de rol (el `estado_id` del pivote dice si siguen vigentes). */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'usuario_rol', 'usuario_id', 'rol_id')
            ->withPivot('estado_id')->withTimestamps();
    }

    /** Asigna un rol (si estaba quitado, lo reactiva). Queda en auditoria. */
    public function asignarRol(Rol $rol): void
    {
        $this->fijarEstadoRol($rol, 'activo');
    }

    /** Quita un rol: NO borra la fila, la pasa a 'inactivo'. Queda en auditoria. */
    public function quitarRol(Rol $rol): void
    {
        $this->fijarEstadoRol($rol, 'inactivo');
    }

    /**
     * Asigna o quita un rol sin borrar la fila. Exige que el ambito del rol coincida con el del
     * usuario (externo o interno). Anota quien lo hizo en la fila y en la auditoria.
     */
    private function fijarEstadoRol(Rol $rol, string $codigoEstado): void
    {
        // Ambito: un usuario de cliente solo recibe roles de cliente, y el personal interno nunca roles de cliente.
        if ($codigoEstado === 'activo' && ($rol->ambito === 'cliente') !== $this->esExterno()) {
            throw new OperacionNoPermitida($this->esExterno()
                ? 'Un usuario de cliente solo puede tener roles de ámbito cliente.'
                : 'Los roles de ámbito cliente son solo para usuarios de un cliente.');
        }
        $nuevo = Estado::idDe('asignacion', $codigoEstado);
        $actual = $this->roles()->where('roles.id', $rol->id)->first()?->pivot->estado_id;

        if ($actual === null) {
            if ($codigoEstado === 'inactivo') {
                return; // nunca tuvo ese rol: no se crea una fila "quitada" sin sentido
            }
            $this->roles()->attach($rol->id, ['estado_id' => $nuevo, 'creado_por_id' => \Illuminate\Support\Facades\Auth::id(), 'actualizado_por_id' => \Illuminate\Support\Facades\Auth::id()]);
        } elseif ((int) $actual !== $nuevo) {
            $this->roles()->updateExistingPivot($rol->id, ['estado_id' => $nuevo, 'actualizado_por_id' => \Illuminate\Support\Facades\Auth::id()]);
        } else {
            return; // ya estaba asi: nada que registrar
        }

        $this->permisosCache = null;
        ServicioAuditoria::registrar(
            $codigoEstado === 'activo' ? 'asignar_rol' : 'quitar_rol',
            'usuario_rol',
            $this->id,
            null,
            ['usuario' => $this->email, 'rol' => $rol->codigo],
        );
    }

    /** Codigos de todos los permisos vigentes del usuario (a traves de roles activos). */
    public function permisosVigentes(): array
    {
        if ($this->permisosCache === null) {
            $this->permisosCache = DB::table('usuario_rol as ur')
                ->join('roles as r', 'r.id', '=', 'ur.rol_id')
                ->join('rol_permiso as rp', 'rp.rol_id', '=', 'r.id')
                ->join('permisos as p', 'p.id', '=', 'rp.permiso_id')
                ->where('ur.usuario_id', $this->id)
                ->where('ur.estado_id', Estado::idDe('asignacion', 'activo'))
                ->where('rp.estado_id', Estado::idDe('asignacion', 'activo'))
                ->where('r.estado_id', Estado::idDe('rol', 'activo'))
                ->where('p.estado_id', Estado::idDe('permiso', 'activo'))
                ->pluck('p.codigo')
                ->unique()
                ->values()
                ->all();
        }

        return $this->permisosCache;
    }

    /** true si el usuario esta activo y tiene el permiso (ej. 'administracion.usuarios.ver'). */
    public function tienePermiso(string $codigo): bool
    {
        return $this->estaEn('activo') && in_array($codigo, $this->permisosVigentes(), true);
    }
}
