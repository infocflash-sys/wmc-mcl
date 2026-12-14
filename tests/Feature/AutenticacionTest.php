<?php

namespace Tests\Feature;

use App\Nucleo\Auditoria\RegistroAuditoria;
use Tests\TestCase;

/** Login, logout y su rastro en la auditoria. */
class AutenticacionTest extends TestCase
{
    public function test_usuario_activo_ingresa_y_queda_auditado(): void
    {
        $usuario = $this->crearUsuario('administrador');

        $this->post('/login', ['email' => $usuario->email, 'clave' => 'clave-de-prueba-1'])
            ->assertRedirect(route('panel'));

        $this->assertAuthenticatedAs($usuario);
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'login', 'usuario_id' => $usuario->id]);
    }

    public function test_usuario_inactivo_o_bloqueado_no_ingresa(): void
    {
        foreach (['inactivo', 'bloqueado'] as $estado) {
            $usuario = $this->crearUsuario(null, $estado);

            $this->post('/login', ['email' => $usuario->email, 'clave' => 'clave-de-prueba-1'])
                ->assertSessionHasErrors('email');

            $this->assertGuest();
        }
    }

    public function test_clave_incorrecta_se_rechaza_y_se_audita(): void
    {
        $usuario = $this->crearUsuario();

        $this->post('/login', ['email' => $usuario->email, 'clave' => 'incorrecta'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'login_fallido', 'entidad_id' => $usuario->id]);
    }

    public function test_se_bloquea_tras_demasiados_intentos(): void
    {
        $usuario = $this->crearUsuario();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $usuario->email, 'clave' => 'mala']);
        }
        // Incluso con la clave correcta, el sexto intento seguido queda bloqueado.
        $this->post('/login', ['email' => $usuario->email, 'clave' => 'clave-de-prueba-1'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'login_bloqueado']);
    }

    public function test_logout_cierra_sesion_y_se_audita(): void
    {
        $usuario = $this->crearUsuario();

        $this->actingAs($usuario)->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertTrue(RegistroAuditoria::where('evento', 'logout')->where('usuario_id', $usuario->id)->exists());
    }

    public function test_zona_autenticada_exige_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/administracion/usuarios')->assertRedirect(route('login'));
    }
}
