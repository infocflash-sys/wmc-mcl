<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\ClienteConfigAereo;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** Ficha del cliente: contactos, direcciones, notas y configuracion aerea. */
class ClienteFichaTest extends TestCase
{
    private function cliente(): Cliente
    {
        return Cliente::create(['codigo' => 'ACME', 'nombre' => 'Acme SA', 'plazo_pago_dias' => 15, 'moneda' => 'USD', 'estado_id' => Estado::idDe('cliente', 'activo')]);
    }

    public function test_agrega_y_edita_contactos_con_un_solo_principal(): void
    {
        $admin = $this->crearUsuario('administrador');
        $c = $this->cliente();

        $this->actingAs($admin)->post(route('clientes.contactos.store', $c->id), ['nombre' => 'Ana', 'tipo' => 'comercial', 'email' => 'ana@acme.test', 'es_principal' => 1])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('clientes.contactos.store', $c->id), ['nombre' => 'Beto', 'tipo' => 'cobranzas', 'telefono' => '+54 11 5555-1234', 'es_principal' => 1])->assertSessionHasNoErrors();

        $this->assertSame(1, $c->contactos()->where('es_principal', true)->count());
        $this->assertTrue($c->contactos()->where('nombre', 'Beto')->first()->es_principal);

        $ana = $c->contactos()->where('nombre', 'Ana')->first();
        $this->actingAs($admin)->put(route('clientes.contactos.update', [$c->id, $ana->id]), ['nombre' => 'Ana Pérez', 'tipo' => 'facturacion', 'email' => 'ana@acme.test'])->assertSessionHasNoErrors();
        $this->assertSame('Ana Pérez', $ana->refresh()->nombre);
        $this->assertDatabaseHas('auditoria_movimientos', ['entidad' => 'cliente_contactos', 'evento' => 'modificar']);
    }

    public function test_contacto_exige_correo_o_telefono_y_valida_formatos(): void
    {
        $admin = $this->crearUsuario('administrador');
        $c = $this->cliente();
        $this->actingAs($admin)->post(route('clientes.contactos.store', $c->id), ['nombre' => 'Sin medio', 'tipo' => 'otro'])->assertSessionHasErrors('email');
        $this->actingAs($admin)->post(route('clientes.contactos.store', $c->id), ['nombre' => 'X', 'tipo' => 'otro', 'email' => 'no-es-correo'])->assertSessionHasErrors('email');
        $this->actingAs($admin)->post(route('clientes.contactos.store', $c->id), ['nombre' => 'X', 'tipo' => 'otro', 'telefono' => 'abc'])->assertSessionHasErrors('telefono');
        $this->actingAs($admin)->post(route('clientes.contactos.store', $c->id), ['nombre' => 'X', 'tipo' => 'inventado', 'email' => 'x@y.test'])->assertSessionHasErrors('tipo');
        $this->assertSame(0, $c->contactos()->count());
    }

    public function test_desactivar_un_contacto_exige_motivo_no_borra_y_le_quita_lo_principal(): void
    {
        $admin = $this->crearUsuario('administrador');
        $c = $this->cliente();
        $this->actingAs($admin)->post(route('clientes.contactos.store', $c->id), ['nombre' => 'Ana', 'tipo' => 'comercial', 'email' => 'ana@acme.test', 'es_principal' => 1]);
        $ana = $c->contactos()->first();

        $this->actingAs($admin)->post(route('clientes.contactos.estado', [$c->id, $ana->id]), ['estado' => 'inactivo'])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('clientes.contactos.estado', [$c->id, $ana->id]), ['estado' => 'inactivo', 'motivo' => 'Se fue de la empresa'])->assertSessionHasNoErrors();

        $ana->refresh();
        $this->assertTrue($ana->estaEn('inactivo'));
        $this->assertFalse($ana->es_principal);
        $this->assertDatabaseHas('historial_estados', ['entidad' => 'cliente_contacto', 'entidad_id' => $ana->id]);
    }

    public function test_no_se_puede_tocar_un_contacto_de_otro_cliente(): void
    {
        $admin = $this->crearUsuario('administrador');
        $a = $this->cliente();
        $b = Cliente::create(['codigo' => 'OTRO', 'nombre' => 'Otro SA', 'plazo_pago_dias' => 15, 'moneda' => 'USD', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $this->actingAs($admin)->post(route('clientes.contactos.store', $a->id), ['nombre' => 'Ana', 'tipo' => 'otro', 'email' => 'a@a.test']);
        $contactoDeA = $a->contactos()->first();

        $this->actingAs($admin)->put(route('clientes.contactos.update', [$b->id, $contactoDeA->id]), ['nombre' => 'Hack', 'tipo' => 'otro', 'email' => 'h@h.test'])->assertNotFound();
        $this->actingAs($admin)->post(route('clientes.contactos.estado', [$b->id, $contactoDeA->id]), ['estado' => 'inactivo', 'motivo' => 'x'])->assertNotFound();
        $this->assertSame('Ana', $contactoDeA->refresh()->nombre);
    }

    public function test_direcciones_se_validan_y_se_desactivan_con_motivo(): void
    {
        $admin = $this->crearUsuario('administrador');
        $c = $this->cliente();
        $this->actingAs($admin)->post(route('clientes.direcciones.store', $c->id), ['tipo' => 'fiscal', 'linea1' => 'Av. Siempre Viva 742', 'ciudad' => 'Buenos Aires', 'pais_codigo' => 'ar'])->assertSessionHasNoErrors();
        $d = $c->direcciones()->first();
        $this->assertSame('AR', $d->pais_codigo);         // se normaliza a mayusculas

        $this->actingAs($admin)->post(route('clientes.direcciones.store', $c->id), ['tipo' => 'fiscal', 'linea1' => 'X', 'ciudad' => 'Y', 'pais_codigo' => 'ARG'])->assertSessionHasErrors('pais_codigo');
        $this->actingAs($admin)->post(route('clientes.direcciones.estado', [$c->id, $d->id]), ['estado' => 'inactivo', 'motivo' => 'Se mudaron'])->assertSessionHasNoErrors();
        $this->assertTrue($d->refresh()->estaEn('inactivo'));
    }

    public function test_configuracion_aerea_se_crea_y_se_actualiza(): void
    {
        $admin = $this->crearUsuario('administrador');
        $c = $this->cliente();
        $tipo = TipoBooking::where('codigo', 'ecommerce')->firstOrFail();

        $this->actingAs($admin)->get(route('aereo.clientes.config', $c->id))->assertOk();
        $this->actingAs($admin)->put(route('aereo.clientes.config.guardar', $c->id), ['tipo_booking_defecto_id' => $tipo->id, 'modo_screening' => 'mcl_completo', 'transporte_habilitado' => 1])->assertSessionHasNoErrors();
        $cfg = ClienteConfigAereo::where('cliente_id', $c->id)->firstOrFail();
        $this->assertSame('mcl_completo', $cfg->modo_screening);
        $this->assertTrue($cfg->transporte_habilitado);
        $this->assertFalse($cfg->solo_pedido_retiro);

        $this->actingAs($admin)->put(route('aereo.clientes.config.guardar', $c->id), ['modo_screening' => 'ninguno'])->assertSessionHasNoErrors();
        $this->assertSame(1, ClienteConfigAereo::where('cliente_id', $c->id)->count());      // una sola fila por cliente
        $this->actingAs($admin)->put(route('aereo.clientes.config.guardar', $c->id), ['modo_screening' => 'inventado'])->assertSessionHasErrors('modo_screening');
    }

    public function test_permisos_de_la_ficha(): void
    {
        $c = $this->cliente();
        $operador = $this->crearUsuario('operador');
        $this->actingAs($operador)->get(route('clientes.show', $c->id))->assertOk()->assertSee('Acme SA');            // ve
        $this->actingAs($operador)->post(route('clientes.contactos.store', $c->id), ['nombre' => 'X', 'tipo' => 'otro', 'email' => 'x@x.test'])->assertForbidden();
        $this->actingAs($operador)->get(route('aereo.clientes.config', $c->id))->assertOk();                          // consulta la config aerea
        $this->actingAs($operador)->put(route('aereo.clientes.config.guardar', $c->id), ['modo_screening' => 'ninguno'])->assertForbidden();

        $sinAcceso = $this->crearUsuario();
        $this->actingAs($sinAcceso)->get(route('clientes.show', $c->id))->assertForbidden();
    }
}
