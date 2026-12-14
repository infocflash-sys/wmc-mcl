<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Cambio, reseteo y recuperacion de clave, clave temporal obligatoria y bloqueo automatico. */
class UsuariosCompletosTest extends TestCase
{
    public function test_usuario_con_clave_temporal_es_llevado_a_cambiarla(): void
    {
        $u = $this->crearUsuario('operador');
        $u->forceFill(['debe_cambiar_clave' => true])->save();

        $this->actingAs($u)->get(route('panel'))->assertRedirect(route('cuenta.clave'));
        $this->actingAs($u)->get(route('cuenta.clave'))->assertOk();
    }

    public function test_cambia_su_clave_y_deja_de_ser_obligatorio(): void
    {
        $u = $this->crearUsuario('operador');
        $u->forceFill(['debe_cambiar_clave' => true])->save();

        $this->actingAs($u)->post(route('cuenta.clave.guardar'), [
            'clave_actual' => 'clave-de-prueba-1', 'clave_nueva' => 'otra-clave-segura-2', 'clave_nueva_confirmation' => 'otra-clave-segura-2',
        ])->assertRedirect(route('panel'));

        $u->refresh();
        $this->assertFalse($u->debe_cambiar_clave);
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'cambio_clave', 'entidad_id' => $u->id]);
        $this->actingAs($u)->get(route('panel'))->assertOk();
    }

    public function test_rechaza_clave_actual_erronea_y_clave_repetida(): void
    {
        $u = $this->crearUsuario('operador');
        $this->actingAs($u)->post(route('cuenta.clave.guardar'), ['clave_actual' => 'mala', 'clave_nueva' => 'otra-clave-segura-2', 'clave_nueva_confirmation' => 'otra-clave-segura-2'])
            ->assertSessionHasErrors('clave_actual');
        $this->actingAs($u)->post(route('cuenta.clave.guardar'), ['clave_actual' => 'clave-de-prueba-1', 'clave_nueva' => 'clave-de-prueba-1', 'clave_nueva_confirmation' => 'clave-de-prueba-1'])
            ->assertSessionHasErrors('clave_nueva');
    }

    public function test_admin_resetea_clave_y_queda_temporal(): void
    {
        $admin = $this->crearUsuario('administrador');
        $u = $this->crearUsuario('operador');

        $this->actingAs($admin)->post(route('usuarios.resetear_clave', $u), ['motivo' => 'Olvido su clave'])
            ->assertRedirect(route('usuarios.index'))->assertSessionHas('ok');

        $this->assertTrue($u->refresh()->debe_cambiar_clave);
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'reset_clave', 'entidad_id' => $u->id]);
    }

    public function test_reseteo_exige_permiso_y_motivo(): void
    {
        $u = $this->crearUsuario('operador');
        $otro = $this->crearUsuario('operador');
        $this->actingAs($u)->post(route('usuarios.resetear_clave', $otro), ['motivo' => 'x'])->assertForbidden();

        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('usuarios.resetear_clave', $otro), [])->assertSessionHasErrors('motivo');
    }

    public function test_recuperacion_por_correo_de_un_solo_uso(): void
    {
        Mail::fake();
        $u = $this->crearUsuario();

        $this->post(route('clave.enviar'), ['email' => $u->email])->assertSessionHas('ok');
        $token = null;
        Mail::assertSentCount(0);   // Mail::raw no encola Mailable; se verifica con la tabla
        $fila = DB::table('recuperaciones_clave')->where('usuario_id', $u->id)->first();
        $this->assertNotNull($fila);
        $this->assertNull($fila->usada_en);

        // Un token que no es el guardado (solo hay hash) no sirve; armamos uno conocido.
        DB::table('recuperaciones_clave')->where('id', $fila->id)->update(['token_hash' => hash('sha256', 'TOKEN-CONOCIDO')]);
        $this->get(route('clave.restablecer', 'TOKEN-CONOCIDO'))->assertOk();
        $this->post(route('clave.restablecer.guardar', 'TOKEN-CONOCIDO'), ['clave_nueva' => 'recuperada-clave-3', 'clave_nueva_confirmation' => 'recuperada-clave-3'])
            ->assertRedirect(route('login'));

        $this->post('/login', ['email' => $u->email, 'clave' => 'recuperada-clave-3'])->assertRedirect(route('panel'));
        $this->post('/logout');
        // Segundo uso del mismo enlace: rechazado.
        $this->get(route('clave.restablecer', 'TOKEN-CONOCIDO'))->assertRedirect(route('clave.olvide'));
    }

    public function test_recuperacion_no_revela_si_el_correo_existe_ni_sirve_vencida(): void
    {
        $this->post(route('clave.enviar'), ['email' => 'noexiste@cargo.test'])->assertSessionHas('ok');
        $this->assertSame(0, DB::table('recuperaciones_clave')->count());

        $u = $this->crearUsuario();
        $this->post(route('clave.enviar'), ['email' => $u->email]);
        DB::table('recuperaciones_clave')->where('usuario_id', $u->id)->update(['token_hash' => hash('sha256', 'VIEJO'), 'expira_en' => now()->subMinute()]);
        $this->get(route('clave.restablecer', 'VIEJO'))->assertRedirect(route('clave.olvide'));
    }

    public function test_la_cuenta_se_bloquea_tras_diez_fallos_consecutivos(): void
    {
        $u = $this->crearUsuario();
        for ($i = 0; $i < 10; $i++) {
            $this->flushSession();
            \Illuminate\Support\Facades\RateLimiter::clear(mb_strtolower($u->email) . '|127.0.0.1');
            $this->post('/login', ['email' => $u->email, 'clave' => 'mala']);
        }
        $this->assertTrue($u->refresh()->estaEn('bloqueado'));
        $this->assertDatabaseHas('historial_estados', ['entidad_id' => $u->id, 'entidad' => 'usuario']);
    }

    public function test_un_ingreso_correcto_reinicia_el_contador(): void
    {
        $u = $this->crearUsuario();
        $this->post('/login', ['email' => $u->email, 'clave' => 'mala']);
        $this->assertSame(1, $u->refresh()->intentos_fallidos);
        $this->post('/login', ['email' => $u->email, 'clave' => 'clave-de-prueba-1']);
        $this->assertSame(0, $u->refresh()->intentos_fallidos);
    }

    public function test_usuario_nuevo_nace_con_clave_a_cambiar(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('usuarios.store'), ['nombre' => 'Nuevo', 'email' => 'nuevo@cargo.test', 'clave' => 'inicial-clave-123'])
            ->assertRedirect(route('usuarios.index'));
        $this->assertTrue(Usuario::where('email', 'nuevo@cargo.test')->first()->debe_cambiar_clave);
    }
}
