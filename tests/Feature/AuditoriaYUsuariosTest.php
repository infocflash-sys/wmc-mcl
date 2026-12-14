<?php

namespace Tests\Feature;

use App\Nucleo\Auditoria\RegistroAuditoria;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Inmutabilidad de la auditoria, permisos por rol y gestion de usuarios desde las pantallas. */
class AuditoriaYUsuariosTest extends TestCase
{
    public function test_la_auditoria_no_se_puede_modificar_ni_borrar(): void
    {
        $this->crearUsuario();
        $registro = RegistroAuditoria::latest('id')->firstOrFail();

        // En la aplicacion...
        try { $registro->update(['evento' => 'otro']); $this->fail('Permitio modificar la auditoria'); } catch (OperacionNoPermitida) { $this->assertTrue(true); }
        try { $registro->delete(); $this->fail('Permitio borrar la auditoria'); } catch (OperacionNoPermitida) { $this->assertTrue(true); }

        // ...y con SQL directo.
        foreach ([
            fn () => DB::table('auditoria_movimientos')->where('id', $registro->id)->update(['evento' => 'otro']),
            fn () => DB::table('auditoria_movimientos')->where('id', $registro->id)->delete(),
            fn () => DB::statement('TRUNCATE TABLE auditoria_movimientos CASCADE'),
        ] as $intento) {
            $this->assertNotNull($this->intentarSql($intento), 'La base permitio alterar la auditoria');
        }
    }

    public function test_crear_usuario_se_audita_sin_guardar_la_clave(): void
    {
        $usuario = $this->crearUsuario();

        $registro = RegistroAuditoria::where('evento', 'crear')->where('entidad', 'usuarios')->where('entidad_id', $usuario->id)->firstOrFail();
        $this->assertSame('[modificado]', $registro->valores_nuevos['clave']);   // nunca el hash ni el texto
    }

    public function test_sin_permiso_da_403_y_con_permiso_entra(): void
    {
        $operador = $this->crearUsuario('operador');
        $gerente = $this->crearUsuario('gerente');

        $this->actingAs($operador)->get('/administracion/usuarios')->assertForbidden();
        $this->actingAs($gerente)->get('/administracion/usuarios')->assertOk();
        // El gerente ve auditoria pero no puede crear usuarios.
        $this->actingAs($gerente)->get('/administracion/auditoria')->assertOk();
        $this->actingAs($gerente)->get('/administracion/usuarios/nuevo')->assertForbidden();
    }

    public function test_administrador_crea_usuario_con_rol_desde_la_pantalla(): void
    {
        $admin = $this->crearUsuario('administrador');
        $rolOperador = \App\Modulos\Administracion\Modelos\Rol::where('codigo', 'operador')->first();

        $this->actingAs($admin)->post('/administracion/usuarios', [
            'nombre' => 'Nuevo Operador',
            'email' => 'nuevo@cargo.test',
            'clave' => 'una-clave-larga-1',
            'roles' => [$rolOperador->id],
        ])->assertRedirect(route('usuarios.index'));

        $nuevo = \App\Modulos\Administracion\Modelos\Usuario::where('email', 'nuevo@cargo.test')->firstOrFail();
        $this->assertTrue($nuevo->estaEn('activo'));
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'asignar_rol', 'entidad' => 'usuario_rol', 'entidad_id' => $nuevo->id]);
    }

    public function test_cambio_de_estado_exige_motivo_y_no_permite_autodesactivarse(): void
    {
        $admin = $this->crearUsuario('administrador');
        $otro = $this->crearUsuario();

        // Sin motivo: rechazado.
        $this->actingAs($admin)->post("/administracion/usuarios/{$otro->id}/estado", ['estado' => 'inactivo'])
            ->assertSessionHasErrors('motivo');
        $this->assertTrue($otro->fresh()->estaEn('activo'));

        // Con motivo: aplicado.
        $this->actingAs($admin)->post("/administracion/usuarios/{$otro->id}/estado", ['estado' => 'inactivo', 'motivo' => 'Baja'])
            ->assertRedirect();
        $this->assertTrue($otro->fresh()->estaEn('inactivo'));

        // Autodesactivarse: rechazado.
        $this->actingAs($admin)->post("/administracion/usuarios/{$admin->id}/estado", ['estado' => 'inactivo', 'motivo' => 'x'])
            ->assertSessionHasErrors('estado');
        $this->assertTrue($admin->fresh()->estaEn('activo'));
    }

    public function test_no_existen_rutas_de_borrado(): void
    {
        $admin = $this->crearUsuario('administrador');
        $otro = $this->crearUsuario();

        // Ninguna ruta acepta DELETE (405 o 404), y el usuario sigue ahi.
        $codigo = $this->actingAs($admin)->delete("/administracion/usuarios/{$otro->id}")->getStatusCode();
        $this->assertContains($codigo, [404, 405]);
        $this->assertDatabaseHas('usuarios', ['id' => $otro->id]);
    }
}
