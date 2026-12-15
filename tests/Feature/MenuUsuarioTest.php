<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** Menu del usuario conectado (arriba a la derecha): nombre, correo, roles, cambiar clave y cerrar sesion. */
class MenuUsuarioTest extends TestCase
{
    public function test_el_menu_muestra_nombre_correo_roles_y_las_dos_acciones(): void
    {
        $u = $this->crearUsuario('administrador', 'activo', 'persona@cargo.test');
        $r = $this->actingAs($u)->get(route('panel'))->assertOk();
        $r->assertSee('class="usuario-menu"', false)->assertSee('persona@cargo.test')->assertSee($u->nombre)->assertSee('Administrador');
        $r->assertSee('Cambiar mi clave')->assertSee('Cerrar sesión');
        $r->assertSee(route('cuenta.clave'), false)->assertSee(route('logout'), false);
    }

    public function test_el_usuario_de_cliente_ve_su_empresa_en_el_menu(): void
    {
        $c = Cliente::create(['codigo' => 'ACME', 'nombre' => 'Acme Importadora', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $u = Usuario::create(['nombre' => 'Ana Cliente', 'email' => 'ana@acme.test', 'clave' => 'clave-de-prueba-1', 'cliente_id' => $c->id, 'estado_id' => Estado::idDe('usuario', 'activo')]);
        $u->asignarRol(Rol::where('codigo', 'cliente')->firstOrFail());

        $this->actingAs($u)->get(route('panel'))->assertOk()->assertSee('Acme Importadora')->assertSee('Ana Cliente');
    }

    public function test_cerrar_sesion_desde_el_menu_funciona(): void
    {
        $u = $this->crearUsuario('operador');
        $this->actingAs($u)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_el_acceso_no_muestra_el_menu(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee('usuario-menu');
    }
    public function test_el_buscador_solo_ofrece_lo_que_el_usuario_puede_ver(): void
    {
        $admin = $this->crearUsuario('administrador');
        $r = $this->actingAs($admin)->get(route('panel'))->assertOk();
        $r->assertSee('id="buscador-menu"', false)->assertSee('data-etiqueta="Usuarios"', false)->assertSee('data-etiqueta="Auditoría"', false)->assertSee('data-etiqueta="Cambiar mi clave"', false);

        $c = Cliente::create(['codigo' => 'ACME', 'nombre' => 'Acme', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $u = Usuario::create(['nombre' => 'Ana', 'email' => 'ana@acme.test', 'clave' => 'clave-de-prueba-1', 'cliente_id' => $c->id, 'estado_id' => Estado::idDe('usuario', 'activo')]);
        $u->asignarRol(Rol::where('codigo', 'cliente')->firstOrFail());
        $r = $this->actingAs($u)->get(route('panel'))->assertOk();
        $r->assertSee('data-etiqueta="Guías (AWB)"', false)->assertSee('data-etiqueta="Panel"', false);
        $r->assertDontSee('data-etiqueta="Usuarios"', false)->assertDontSee('data-etiqueta="Auditoría"', false)->assertDontSee('data-etiqueta="Parámetros"', false);
    }
}