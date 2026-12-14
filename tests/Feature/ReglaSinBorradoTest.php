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
        foreach (['estados', 'modulos', 'roles', 'permisos', 'usuarios', 'rol_permiso', 'usuario_rol', 'estado_transiciones'] as $tabla) {
            // DELETE fila por fila...
            $mensaje = $this->intentarSql(fn () => DB::table($tabla)->delete());
            $this->assertNotNull($mensaje, "La tabla {$tabla} permitio borrar.");
            $this->assertStringContainsString('No se permite borrar', $mensaje, $tabla);

            // ...y tambien el vaciado masivo (TRUNCATE).
            $mensaje = $this->intentarSql(fn () => DB::statement("TRUNCATE TABLE {$tabla} CASCADE"));
            $this->assertNotNull($mensaje, "La tabla {$tabla} permitio TRUNCATE.");
        }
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
