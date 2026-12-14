<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Rol;
use App\Nucleo\Auditoria\RegistroAuditoria;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Regla central: NUNCA SE BORRA UN ELEMENTO, SE CAMBIA DE ESTADO.
 * Se prueba en la aplicacion Y directamente sobre la base (SQL crudo).
 */
class ReglaSinBorradoTest extends TestCase
{
    public function test_borrar_desde_la_aplicacion_esta_prohibido(): void
    {
        $usuario = $this->crearUsuario();

        $this->expectException(OperacionNoPermitida::class);
        $usuario->delete();
    }

    public function test_borrar_con_sql_directo_lo_frena_la_base_de_datos(): void
    {
        $usuario = $this->crearUsuario();

        $mensaje = $this->intentarSql(fn () => DB::table('usuarios')->where('id', $usuario->id)->delete());

        $this->assertNotNull($mensaje, 'La base permitio borrar un usuario.');
        $this->assertStringContainsString('No se permite borrar', $mensaje);
        $this->assertDatabaseHas('usuarios', ['id' => $usuario->id]);
    }

    public function test_todas_las_tablas_de_negocio_estan_protegidas(): void
    {
        // Con datos: borrar fila por fila debe fallar en las tablas que ya tienen filas sembradas.
        // (TRUNCATE no dispara triggers en MariaDB: se cubre con privilegios, ver CLAUDE.md).
        foreach (['estados', 'modulos', 'roles', 'permisos', 'usuarios', 'rol_permiso', 'usuario_rol', 'estado_transiciones', 'aeropuertos', 'aereo_tipos_booking', 'aereo_tipos_carga'] as $tabla) {
            $mensaje = $this->intentarSql(fn () => DB::table($tabla)->delete());
            $this->assertNotNull($mensaje, "La tabla {$tabla} permitio borrar.");
            $this->assertStringContainsString('No se permite borrar', $mensaje, $tabla);
        }
    }

    /**
     * Guarda automatica para TODO modulo futuro: cualquier tabla con columna `estado_id` (o de las de
     * soporte) debe tener trigger anti-borrado, y las que tienen `estado_id` ademas el de transiciones.
     * Si un modulo nuevo olvida protegerse, esta prueba falla.
     */
    public function test_toda_tabla_con_estado_tiene_triggers_de_proteccion(): void
    {
        $base = DB::getDatabaseName();
        $conEstado = DB::table('information_schema.COLUMNS')->where('TABLE_SCHEMA', $base)->where('COLUMN_NAME', 'estado_id')->pluck('TABLE_NAME');
        $soporte = collect(['estados', 'estado_transiciones', 'historial_estados', 'auditoria_movimientos']);

        $triggers = DB::table('information_schema.TRIGGERS')->where('TRIGGER_SCHEMA', $base)->get(['EVENT_OBJECT_TABLE', 'EVENT_MANIPULATION', 'TRIGGER_NAME']);
        $sinBorrado = $triggers->where('EVENT_MANIPULATION', 'DELETE')->pluck('EVENT_OBJECT_TABLE');
        $conTransicion = $triggers->filter(fn ($t) => str_ends_with($t->TRIGGER_NAME, '_transicion'))->pluck('EVENT_OBJECT_TABLE');

        $this->assertGreaterThan(8, $conEstado->count());
        $this->assertSame([], $conEstado->merge($soporte)->diff($sinBorrado)->values()->all(), 'Tablas sin trigger anti-borrado');
        $this->assertSame([], $conEstado->diff($conTransicion)->values()->all(), 'Tablas con estado_id sin trigger de transiciones');
    }

    public function test_el_correo_es_unico_sin_distinguir_mayusculas(): void
    {
        $this->crearUsuario(null, 'activo', 'Persona@Ejemplo.com');

        $mensaje = $this->intentarSql(fn () => $this->crearUsuario(null, 'activo', 'persona@ejemplo.COM'));

        $this->assertNotNull($mensaje, 'Permitio un correo repetido con otras mayusculas.');
    }

    public function test_cambiar_estado_registra_antes_despues_y_motivo(): void
    {
        $usuario = $this->crearUsuario();

        $usuario->cambiarEstado('inactivo', 'Se fue de la empresa');

        $this->assertTrue($usuario->fresh()->estaEn('inactivo'));
        $registro = RegistroAuditoria::where('evento', 'cambio_estado')->where('entidad_id', $usuario->id)->latest('id')->first();
        $this->assertNotNull($registro);
        $this->assertSame('Se fue de la empresa', $registro->motivo);
        $this->assertNotEquals($registro->valores_anteriores['estado_id'], $registro->valores_nuevos['estado_id']);
    }

    public function test_quitar_un_rol_no_borra_la_fila_la_pasa_a_inactivo(): void
    {
        $usuario = $this->crearUsuario('operador');
        $rol = Rol::where('codigo', 'operador')->first();

        $usuario->quitarRol($rol);

        $fila = DB::table('usuario_rol')->where('usuario_id', $usuario->id)->where('rol_id', $rol->id)->first();
        $this->assertNotNull($fila, 'la fila debe seguir existiendo');
        $this->assertSame('inactivo', DB::table('estados')->where('id', $fila->estado_id)->value('codigo'));
        $this->assertFalse($usuario->tienePermiso('administracion.usuarios.ver'));
    }
}
