<?php

namespace Tests\Feature;

use App\Nucleo\Seguridad\ReglaClaveSegura;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/** Seguridad de acceso: cabeceras, captcha, honeypot, token de tiempo, bloqueo de scripts y politica de claves. */
class SeguridadAccesoTest extends TestCase
{
    private const NAVEGADOR = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0 Safari/537.36';

    /** Recupera el codigo del captcha de la sesion probando los 90.000 codigos (solo posible en pruebas: la sesion guarda un HMAC). */
    private function codigoCaptcha(): string
    {
        $hash = session('captcha_hash');
        for ($n = 10000; $n <= 99999; $n++) {
            if (hash_equals($hash, hash_hmac('sha256', (string) $n, (string) config('app.key')))) {
                return (string) $n;
            }
        }
        $this->fail('No se pudo resolver el captcha de la sesion.');
    }

    public function test_las_respuestas_llevan_cabeceras_de_seguridad(): void
    {
        $r = $this->get('/login');
        $r->assertHeader('X-Frame-Options', 'DENY');
        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("script-src 'self'", $r->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
    }

    public function test_el_captcha_es_una_imagen_sin_texto_legible(): void
    {
        $r = $this->get(route('captcha'));
        $r->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringNotContainsString('<text', $r->getContent());
        $this->assertNotNull(session('captcha_hash'));
    }

    public function test_tras_varios_fallos_se_exige_captcha_y_con_el_codigo_correcto_ingresa(): void
    {
        config(['seguridad.captcha_tras_fallos' => 3]);
        $u = $this->crearUsuario();

        for ($i = 0; $i < 3; $i++) {
            $this->post('/login', ['email' => $u->email, 'clave' => 'mala']);
        }
        $this->get('/login')->assertSee('Verificación');

        // Con la clave correcta pero sin captcha: se rechaza y no se prueba la credencial.
        $this->post('/login', ['email' => $u->email, 'clave' => 'clave-de-prueba-1'])->assertSessionHasErrors('captcha');
        $this->assertGuest();

        $this->get(route('captcha'));
        $this->post('/login', ['email' => $u->email, 'clave' => 'clave-de-prueba-1', 'captcha' => $this->codigoCaptcha()])->assertRedirect(route('panel'));
        $this->assertAuthenticatedAs($u);
    }

    public function test_el_captcha_se_consume_y_uno_equivocado_no_bloquea_la_cuenta(): void
    {
        config(['seguridad.captcha_tras_fallos' => 1]);
        $u = $this->crearUsuario();
        $this->post('/login', ['email' => $u->email, 'clave' => 'mala']);

        $this->get(route('captcha'));
        $codigo = $this->codigoCaptcha();
        $this->post('/login', ['email' => $u->email, 'clave' => 'clave-de-prueba-1', 'captcha' => '00000'])->assertSessionHasErrors('captcha');
        // El mismo codigo ya no sirve: el desafio se consumio con el primer intento.
        $this->post('/login', ['email' => $u->email, 'clave' => 'clave-de-prueba-1', 'captcha' => $codigo])->assertSessionHasErrors('captcha');
        $this->assertSame(1, $u->refresh()->intentos_fallidos);   // solo conto la clave mala, no los captchas
    }

    public function test_honeypot_rechaza_al_robot_y_lo_audita(): void
    {
        $u = $this->crearUsuario();
        $this->post('/login', ['email' => $u->email, 'clave' => 'clave-de-prueba-1', 'sitio_web' => 'http://spam.test'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'bot_detectado']);
    }

    public function test_token_de_tiempo_exigido_rechaza_envio_sin_token_o_demasiado_rapido(): void
    {
        config(['seguridad.exigir_token_formulario' => true, 'seguridad.tiempo_minimo_formulario' => 2]);
        $u = $this->crearUsuario();
        $datos = ['email' => $u->email, 'clave' => 'clave-de-prueba-1'];

        $this->post('/login', $datos)->assertSessionHasErrors('email');                                                       // sin token
        $this->post('/login', $datos + ['_t' => 'adulterado'])->assertSessionHasErrors('email');                              // token falso
        $this->post('/login', $datos + ['_t' => Crypt::encryptString((string) time())])->assertSessionHasErrors('email');     // instantaneo
        $this->assertGuest();

        $this->post('/login', $datos + ['_t' => Crypt::encryptString((string) (time() - 10))])->assertRedirect(route('panel')); // humano
    }

    public function test_se_bloquean_clientes_de_script_y_sin_user_agent(): void
    {
        config(['seguridad.bloquear_automatizacion' => true]);
        $u = $this->crearUsuario();
        $datos = ['email' => $u->email, 'clave' => 'clave-de-prueba-1'];

        $this->withHeader('User-Agent', 'curl/8.4.0')->post('/login', $datos)->assertForbidden();
        $this->withHeader('User-Agent', 'python-requests/2.31')->post('/login', $datos)->assertForbidden();
        $this->withHeader('User-Agent', 'Mozilla/5.0 HeadlessChrome/126.0')->post('/login', $datos)->assertForbidden();
        $this->withHeader('User-Agent', '')->post('/login', $datos)->assertForbidden();
        $this->assertGuest();

        $this->withHeader('User-Agent', self::NAVEGADOR)->post('/login', $datos)->assertRedirect(route('panel'));
    }

    public function test_politica_de_claves(): void
    {
        $regla = fn (string $clave, ?string $email = null) => Validator::make(['c' => $clave], ['c' => [new ReglaClaveSegura($email)]])->passes();

        $this->assertFalse($regla('abcdefghijkl'));                         // un solo tipo de caracter
        $this->assertFalse($regla('Password-2026!'));                       // palabra comun
        $this->assertFalse($regla('Aaaaa1111bbbb'));                        // repeticion
        $this->assertFalse($regla('Maria-Lopez-2026', 'maria-lopez@x.com')); // contiene el usuario
        $this->assertTrue($regla('Cielo-Azul-2026', 'maria@x.com'));
    }

    public function test_el_cambio_de_clave_aplica_la_politica(): void
    {
        $u = $this->crearUsuario('operador');
        $this->actingAs($u)->post(route('cuenta.clave.guardar'), ['clave_actual' => 'clave-de-prueba-1', 'clave_nueva' => 'qwertyuiop12', 'clave_nueva_confirmation' => 'qwertyuiop12'])
            ->assertSessionHasErrors('clave_nueva');
    }
}
