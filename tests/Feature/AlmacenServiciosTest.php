<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Modulos\Almacen\Modelos\ServicioEntrega;
use App\Modulos\Almacen\Modelos\ServicioOrden;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** ALMACEN, servicios de bodega: circuito de la orden de servicio (SO), servicios, inspecciones, entregas (DO), anulacion y aislamiento. */
class AlmacenServiciosTest extends TestCase
{
    /** Cliente de prueba. */
    private function cliente(string $codigo): Cliente
    {
        return Cliente::create(['codigo' => $codigo, 'nombre' => 'Cliente ' . $codigo, 'estado_id' => Estado::idDe('cliente', 'activo')]);
    }

    public function test_circuito_completo_de_la_orden(): void
    {
        $c = $this->cliente('SVA');
        $op = $this->crearUsuario('operador');
        $r = $this->actingAs($op)->post(route('almacen.servicios.store'), ['cliente_id' => $c->id, 'awb_numero' => '134-1234567', 'tipo_carga' => 'GENERAL', 'modo_carga' => 'LOC', 'piezas_declaradas' => 4]);
        $orden = ServicioOrden::latest('id')->first();
        $r->assertRedirect(route('almacen.servicios.show', $orden->id));
        $this->assertMatchesRegularExpression('/^SO-\d{6}-0001$/', $orden->numero);
        $this->assertSame('solicitada', $orden->estado->codigo);

        $this->actingAs($op)->post(route('almacen.servicios.item', $orden->id), ['tipo' => 'in_out'])->assertSessionHasNoErrors();
        $item = $orden->items()->first();
        $this->actingAs($op)->post(route('almacen.servicios.avanzar', $orden->id), ['estado' => 'recibida'])->assertSessionHas('ok');
        $this->actingAs($op)->post(route('almacen.servicios.item_estado', [$orden->id, $item->id]), ['estado' => 'completado'])->assertSessionHas('ok');
        $this->assertNotNull($item->fresh()->completado_en);
        $this->actingAs($op)->post(route('almacen.servicios.inspeccion', $orden->id), ['resultado' => 'pass', 'piezas_inspeccionadas' => 4, 'piezas_total' => 4])->assertSessionHas('ok');
        $this->actingAs($op)->post(route('almacen.servicios.entrega', $orden->id), ['entregar_en' => 'MIA'])->assertSessionHas('ok');
        $do = ServicioEntrega::first();
        $this->assertSame('WS-DO-00001', $do->numero);
        $this->actingAs($op)->post(route('almacen.servicios.entregada', [$orden->id, $do->id]))->assertSessionHas('ok');
        $this->assertSame('entregada', $do->fresh()->estado->codigo);
        $this->actingAs($op)->post(route('almacen.servicios.avanzar', $orden->id), ['estado' => 'completada'])->assertSessionHas('ok');
        $this->assertNotNull($orden->fresh()->completada_en);
        $this->actingAs($op)->get(route('almacen.servicios.show', $orden->id))->assertOk()->assertSee('WS-DO-00001');
    }

    public function test_anular_exige_permiso_y_motivo_y_la_facturada_no_se_anula(): void
    {
        $orden = ServicioOrden::solicitar(['cliente_id' => $this->cliente('SVB')->id]);
        $this->actingAs($this->crearUsuario('operador'))->post(route('almacen.servicios.anular', $orden->id), ['motivo' => 'cargada por error'])->assertForbidden();
        $g = $this->crearUsuario('gerente');
        $this->actingAs($g)->post(route('almacen.servicios.anular', $orden->id), ['motivo' => 'x'])->assertSessionHasErrors('motivo');
        $this->actingAs($g)->post(route('almacen.servicios.anular', $orden->id), ['motivo' => 'cargada por error'])->assertSessionHas('ok');
        $this->assertSame('anulada', $orden->fresh()->estado->codigo);
        $f = ServicioOrden::solicitar(['cliente_id' => $orden->cliente_id]);
        $f->avanzar('recibida');
        $f->avanzar('completada');
        $f->cambiarEstado('facturada');
        $this->actingAs($g)->post(route('almacen.servicios.anular', $f->id), ['motivo' => 'ya facturada'])->assertSessionHas('error');
        $this->assertSame('facturada', $f->fresh()->estado->codigo);
    }

    public function test_el_cliente_externo_solo_ve_sus_ordenes(): void
    {
        $a = ServicioOrden::solicitar(['cliente_id' => $this->cliente('SVC')->id]);
        $b = ServicioOrden::solicitar(['cliente_id' => $this->cliente('SVD')->id]);
        $u = Usuario::create(['nombre' => 'Ext', 'email' => 'svc@cliente.test', 'clave' => 'clave-de-prueba-1', 'cliente_id' => $a->cliente_id, 'estado_id' => Estado::idDe('usuario', 'activo')]);
        $u->asignarRol(Rol::where('codigo', 'cliente')->firstOrFail());
        $this->actingAs($u);
        $this->assertSame([$a->id], ServicioOrden::pluck('id')->all());
        $this->assertNull(ServicioOrden::find($b->id));
    }
}
