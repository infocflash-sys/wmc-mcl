<?php

namespace Tests\Feature;

use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** ALMACEN, recibos (WR): alta numerada, lineas con cbm calculado y totales, cancelar con motivo, aislamiento por cliente y permisos. */
class AlmacenRecibosTest extends TestCase
{
    public function test_alta_lineas_totales_y_cancelacion(): void
    {
        $admin = $this->crearUsuario('administrador');
        $c = Cliente::create(['codigo' => 'ALMT', 'nombre' => 'Cliente almacen', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $this->actingAs($admin)->post(route('almacen.recibos.store'), ['cliente_id' => $c->id, 'tipo_carga' => 'LOC', 'po_numero' => 'PO-1', 'piezas_declaradas' => 3])->assertSessionHas('ok');
        $r = Recibo::latest('id')->firstOrFail();
        $this->assertStringStartsWith('WR-', $r->numero);

        $this->actingAs($admin)->post(route('almacen.recibos.linea', $r->id), ['embalaje' => 'SKID', 'cantidad' => 2, 'largo_cm' => 100, 'ancho_cm' => 100, 'alto_cm' => 100, 'peso_kg' => 300])->assertSessionHas('ok');
        $this->actingAs($admin)->post(route('almacen.recibos.linea', $r->id), ['embalaje' => 'BOX', 'cantidad' => 1, 'cbm' => 0.5, 'peso_kg' => 20])->assertSessionHas('ok');
        $l1 = \App\Modulos\Almacen\Modelos\ReciboLinea::withoutGlobalScopes()->where('recibo_id', $r->id)->orderBy('orden')->first();
        $this->assertSame('kg', $l1->peso_unidad);                                  // defecto #17: queda lo tipeado y su unidad
        $this->assertEquals(300, $l1->peso_original);
        $r->refresh();
        $this->assertSame(3, (int) $r->total_cantidad);
        $this->assertSame('2.5000', $r->total_cbm);                                   // 2 x (1 m3) + 0,5
        $this->assertSame('320.000', $r->total_peso_kg);
        $this->actingAs($admin)->post(route('almacen.recibos.linea', $r->id), ['cantidad' => 0])->assertSessionHasErrors('cantidad');
        $this->actingAs($admin)->get(route('almacen.recibos.show', $r->id))->assertOk()->assertSee($r->numero)->assertSee('SKID');
        $this->actingAs($admin)->get(route('almacen.recibos.index', ['q' => 'PO-1']))->assertOk()->assertSee($r->numero);

        $this->actingAs($admin)->post(route('almacen.recibos.cancelar', $r->id), [])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('almacen.recibos.cancelar', $r->id), ['motivo' => 'Cargado por error'])->assertSessionHas('ok');
        $this->assertTrue($r->fresh()->estaEn('cancelado'));
        $this->actingAs($admin)->post(route('almacen.recibos.linea', $r->id), ['cantidad' => 1])->assertSessionHas('error');   // ya no admite lineas
        $this->actingAs($admin)->post(route('almacen.recibos.cancelar', $r->id), ['motivo' => 'Otra vez'])->assertSessionHas('error');   // ya cancelado
        $this->actingAs($this->crearUsuario('gerente'))->post(route('almacen.recibos.store'), [])->assertForbidden();
    }

    public function test_un_cliente_externo_solo_ve_sus_recibos(): void
    {
        $a = Cliente::create(['codigo' => 'ALMA', 'nombre' => 'Cliente A', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $b = Cliente::create(['codigo' => 'ALMB', 'nombre' => 'Cliente B', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $estado = Estado::idDe('alm_recibo', 'recibido');
        $ra = Recibo::create(['numero' => 'WR-T-A', 'cliente_id' => $a->id, 'tipo_carga' => 'LOC', 'estado_id' => $estado]);
        $rb = Recibo::create(['numero' => 'WR-T-B', 'cliente_id' => $b->id, 'tipo_carga' => 'LOC', 'estado_id' => $estado]);
        $u = \App\Modulos\Administracion\Modelos\Usuario::create(['nombre' => 'Externo A', 'email' => 'externoa@cliente.test', 'clave' => 'clave-de-prueba-1', 'cliente_id' => $a->id, 'estado_id' => Estado::idDe('usuario', 'activo')]);
        $u->asignarRol(\App\Modulos\Administracion\Modelos\Rol::where('codigo', 'cliente')->firstOrFail());
        $this->actingAs($u);
        $this->assertSame([$ra->id], Recibo::pluck('id')->all());                       // el filtro global deja solo los suyos
        $this->assertNull(Recibo::find($rb->id));
    }
}
