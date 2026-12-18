<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Servicios\SegundoFactor;
use App\Nucleo\Seguridad\Totp;
use Tests\TestCase;

/** Segundo factor TOTP: algoritmo, alta, ingreso en dos pasos, codigos de respaldo y obligatoriedad por rol. */
class SegundoFactorTest extends TestCase
{
    /** Vector de prueba oficial de RFC 6238 (secreto "12345678901234567890", T=59 s => 94287082; 6 digitos: 287082). */
    public function test_totp_coincide_con_el_vector_del_rfc(): void
    {
        $secreto = Totp::base32('12345678901234567890');
        $this->assertSame('287082', Totp::codigo($secreto, intdiv(59, 30)));
        $this->assertNotNull(Totp::verificar($secreto, '287082', null, 59));
        $this->assertNull(Totp::verificar($secreto, '000000', null, 59));
        $this->assertNull(Totp::verificar($secreto, '287082', intdiv(59, 30), 59), 'un codigo ya usado no sirve de nuevo');
    }

    /** Activa el segundo factor del usuario y devuelve [secreto, codigos de respaldo]. */
    private function activar($usuario): array
    {
        $servicio = app(SegundoFactor::class);
        $secreto = $servicio->prepararAlta($usuario);
        $respaldo = $servicio->confirmar($usuario, Totp::codigo($secreto, intdiv(time(), 30)));

        return [$secreto, $respaldo];
    }

    /** El alta exige un codigo valido y entrega 8 codigos de respaldo; el secreto se guarda cifrado. */
    public function test_alta_con_confirmacion_y_secreto_cifrado(): void
    {
        $u = $this->crearUsuario('operador');
        $secreto = app(SegundoFactor::class)->prepararAlta($u);
        $this->assertNull(app(SegundoFactor::class)->confirmar($u, '000000'));
        [, $respaldo] = $this->activar($u->fresh());
        $this->assertCount(8, $respaldo);
        $this->assertNotSame($secreto, \DB::table('usuarios')->where('id', $u->id)->value('totp_secreto'));
        $this->assertTrue(app(SegundoFactor::class)->activo($u->fresh()));
    }

    /** Con segundo factor activo, la clave sola no abre sesion: hace falta el codigo. */
    public function test_ingreso_en_dos_pasos(): void
    {
        $u = $this->crearUsuario('operador', 'activo', 'dos@cargo.test');
        [$secreto] = $this->activar($u);

        $this->post('/login', ['email' => 'dos@cargo.test', 'clave' => 'clave-de-prueba-1'])->assertRedirect(route('login.segundo_factor'));
        $this->assertGuest();
        $this->post('/login/segundo-factor', ['codigo' => '123456'])->assertSessionHasErrors('codigo');
        $this->assertGuest();
        // El codigo del paso ya usado en el alta se rechaza; se usa el del paso siguiente (la ventana admite +1).
        $codigo = Totp::codigo($secreto, intdiv(time(), 30) + 1);
        $this->post('/login/segundo-factor', ['codigo' => $codigo])->assertRedirect(route('panel'));
        $this->assertAuthenticatedAs($u);
    }

    /** Un codigo de respaldo sirve una sola vez. */
    public function test_codigo_de_respaldo_de_un_solo_uso(): void
    {
        $u = $this->crearUsuario('operador', 'activo', 'res@cargo.test');
        [, $respaldo] = $this->activar($u);

        $this->post('/login', ['email' => 'res@cargo.test', 'clave' => 'clave-de-prueba-1']);
        $this->post('/login/segundo-factor', ['codigo' => $respaldo[0]])->assertRedirect(route('panel'));
        $this->post('/logout');

        $this->post('/login', ['email' => 'res@cargo.test', 'clave' => 'clave-de-prueba-1']);
        $this->post('/login/segundo-factor', ['codigo' => $respaldo[0]])->assertSessionHasErrors('codigo');
        $this->assertGuest();
    }

    /** Administrador y gerente sin segundo factor solo pueden ir a activarlo; operador no. */
    public function test_obligatorio_para_administrador_y_gerente(): void
    {
        config(['seguridad.segundo_factor_obligatorio' => true]);
        foreach (['administrador', 'gerente'] as $rol) {
            $this->actingAs($this->crearUsuario($rol))->get('/')->assertRedirect(route('cuenta.segundo_factor'));
        }
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->get('/cuenta/segundo-factor')->assertOk()->assertSee('svg');
        $this->actingAs($this->crearUsuario('operador'))->get('/')->assertOk();
        // Con el factor activado ya pasa, y no puede desactivarlo.
        $this->activar($admin->fresh());
        $this->actingAs($admin->fresh())->get('/')->assertOk();
        $this->post('/cuenta/segundo-factor/desactivar', ['clave_actual' => 'clave-de-prueba-1', 'codigo' => '000000'])->assertSessionHasErrors('clave_actual');
    }

    /** El comando de consola reinicia el segundo factor y consume los respaldos. */
    public function test_reinicio_por_consola(): void
    {
        $u = $this->crearUsuario('operador', 'activo', 'rei@cargo.test');
        $this->activar($u);
        $this->artisan('usuarios:reiniciar-segundo-factor', ['email' => 'rei@cargo.test'])->assertSuccessful();
        $this->assertFalse(app(SegundoFactor::class)->activo($u->fresh()));
        $this->assertSame(0, app(SegundoFactor::class)->respaldoDisponible($u->fresh()));
    }
}
