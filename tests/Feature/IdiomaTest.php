<?php

namespace Tests\Feature;

use App\Nucleo\Idioma\ExtractorTextos;
use App\Nucleo\Idioma\TraductorHtml;
use Tests\TestCase;

/** IDIOMA: banderas, cambio es/en que se recuerda, traduccion de la respuesta HTML y diccionario completo (sin textos nuevos sin traducir). */
class IdiomaTest extends TestCase
{
    public function test_el_acceso_y_el_panel_muestran_las_banderas(): void
    {
        $this->get('/login')->assertOk()->assertSee('bandera-ar.svg')->assertSee('bandera-us.svg');
        $this->actingAs($this->crearUsuario('gerente'))->get(route('cuenta_corriente.index'))->assertOk()->assertSee('bandera-us.svg');
    }

    public function test_cambiar_a_ingles_traduce_la_pantalla_y_volver_a_espanol_la_restituye(): void
    {
        $u = $this->crearUsuario('gerente');
        $this->actingAs($u)->get(route('cuenta_corriente.index'))->assertSee('Cuenta corriente de clientes', false);
        $this->actingAs($u)->from(route('cuenta_corriente.index'))->get(route('idioma.cambiar', 'en'))->assertRedirect(route('cuenta_corriente.index'));
        $r = $this->actingAs($u)->get(route('cuenta_corriente.index'))->assertOk();
        $r->assertSee('Customer account statement', false)->assertDontSee('Cuenta corriente de clientes', false)->assertSee('lang="en"', false);
        $r->assertSee('Change my password', false);                                       // el menu de usuario tambien
        $this->actingAs($u)->get(route('idioma.cambiar', 'es'))->assertRedirect();
        $this->actingAs($u)->get(route('cuenta_corriente.index'))->assertSee('Cuenta corriente de clientes', false);
        $this->get('/idioma/fr')->assertNotFound();
    }

    public function test_el_login_tambien_se_traduce(): void
    {
        $this->get(route('idioma.cambiar', 'en'));
        $this->get('/login')->assertOk()->assertDontSee('Ingresar', false)->assertSee('Sign in', false);
    }

    public function test_el_traductor_respeta_scripts_datos_y_fragmentos(): void
    {
        $t = new TraductorHtml();
        $html = '<p title="Volver">Cuenta corriente de clientes</p><script>var a="Cuenta corriente de clientes";</script><textarea>Cuenta corriente de clientes</textarea><td>Express Line</td>';
        $o = $t->html($html);
        $this->assertStringContainsString('<script>var a="Cuenta corriente de clientes";</script>', $o);
        $this->assertStringContainsString('<textarea>Cuenta corriente de clientes</textarea>', $o);
        $this->assertStringContainsString('<td>Express Line</td>', $o);
        $this->assertStringContainsString('Customer account statement', $o);
    }

    public function test_el_diccionario_cubre_todos_los_textos_de_las_vistas_y_mensajes(): void
    {
        $dic = json_decode(file_get_contents(base_path('lang/en.json')), true);
        $faltan = collect((new ExtractorTextos())->todos())->filter(fn ($t) => ($dic[$t] ?? '') === '')->values();
        $this->assertSame([], $faltan->take(15)->all(), 'Hay ' . $faltan->count() . ' textos sin traducir: corra "php artisan idioma:extraer" y complete lang/en.json');
    }
}
