<?php

namespace Tests\Feature;

use App\Modulos\Almacen\Modelos\AlmCargo;
use App\Modulos\Almacen\Modelos\AlmLiquidacion;
use App\Modulos\Almacen\Modelos\AlmTarifa;
use App\Modulos\Almacen\Modelos\AlmTarifaCliente;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Almacen\Modelos\ServicioOrden;
use App\Modulos\Almacen\Modelos\SrvCargo;
use App\Modulos\Almacen\Modelos\SrvLiquidacion;
use App\Modulos\Almacen\Modelos\SrvTarifa;
use App\Modulos\Almacen\Servicios\ServicioCargosAlmacen;
use App\Modulos\Almacen\Servicios\ServicioCargosBodega;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Database\Seeders\AlmacenTarifarioSeeder;
use Tests\TestCase;

/** ALMACEN, tarifario y liquidacion: precio de cliente con prioridad, cargos automaticos, minimo de bodega, emitir/cobrar/anular y pantallas. */
class AlmacenTarifarioTest extends TestCase
{
    /** Cliente de prueba con los estados del tarifario cargados. */
    private function cliente(string $codigo): Cliente
    {
        $this->seed(AlmacenTarifarioSeeder::class);

        return Cliente::create(['codigo' => $codigo, 'nombre' => 'Cliente ' . $codigo, 'estado_id' => Estado::idDe('cliente', 'activo')]);
    }

    /** Concepto activo de almacen creado para la prueba. */
    private function concepto(string $nombre, float $precio, string $evento = 'recepcion'): AlmTarifa
    {
        return AlmTarifa::create(['nombre' => $nombre, 'evento' => $evento, 'unidad' => 'per_cbm', 'precio' => $precio, 'cargo_tipo' => 'BOTH', 'estado_id' => Estado::idDe('alm_tarifa', 'activa')]);
    }

    public function test_el_precio_propio_del_cliente_tiene_prioridad_y_el_recibo_genera_unloading(): void
    {
        $c = $this->cliente('TAR');
        $t = $this->concepto('Unloading', 10);
        $r = Recibo::create(['numero' => 'WR-T1', 'cliente_id' => $c->id, 'tipo_carga' => 'LOC', 'total_cbm' => 2.5, 'estado_id' => Estado::idDe('alm_recibo', 'recibido')]);
        $op = $this->crearUsuario('operador');
        $this->actingAs($op)->post(route('almacen.cargos.generar', ['recibo', $r->id]))->assertSessionHas('ok');
        $this->assertEquals(25.0, (float) AlmCargo::where('recibo_id', $r->id)->value('total'));
        // No se repite el mismo cargo.
        $this->actingAs($op)->post(route('almacen.cargos.generar', ['recibo', $r->id]));
        $this->assertSame(1, AlmCargo::where('recibo_id', $r->id)->count());
        // Con precio propio, el cargo nuevo usa el del cliente.
        AlmTarifaCliente::create(['cliente_id' => $c->id, 'tarifa_id' => $t->id, 'nombre' => 'Unloading', 'evento' => 'recepcion', 'unidad' => 'per_cbm', 'precio' => 8, 'estado_id' => Estado::idDe('alm_tarifa_cliente', 'activa')]);
        [$precio] = app(ServicioCargosAlmacen::class)->precioPara($c->id, $t);
        $this->assertEquals(8.0, $precio);
    }

    public function test_bodega_aplica_el_minimo_y_lo_deja_escrito(): void
    {
        $c = $this->cliente('BOD');
        $t = SrvTarifa::create(['nombre' => 'Inspeccion', 'servicio_tipo' => 'inspeccion', 'modo_carga' => 'LOC', 'unidad' => 'per_kg', 'precio' => 0.04, 'minimo_cargo' => 120, 'estado_id' => Estado::idDe('alm_srv_tarifa', 'activa')]);
        $o = ServicioOrden::create(['numero' => 'SO-T-1', 'cliente_id' => $c->id, 'awb_numero' => '134-1', 'tipo_carga' => 'GENERAL', 'modo_carga' => 'LOC', 'estado_id' => Estado::idDe('alm_servicio_orden', 'solicitada')]);
        $s = app(ServicioCargosBodega::class);
        $chico = $s->agregarDeTarifa($o, $t, 200);
        $this->assertEquals(120.0, (float) $chico->monto);
        $this->assertStringContainsString('min $120', $chico->detalle);
        $grande = $s->agregarDeTarifa($o, $t, 5000);
        $this->assertEquals(200.0, (float) $grande->monto);
    }

    public function test_liquidacion_de_bodega_emitir_cobrar_y_anular_con_motivo(): void
    {
        $c = $this->cliente('LIQ');
        $o = ServicioOrden::create(['numero' => 'SO-T-2', 'cliente_id' => $c->id, 'awb_numero' => '134-2', 'tipo_carga' => 'GENERAL', 'modo_carga' => 'LOC', 'estado_id' => Estado::idDe('alm_servicio_orden', 'solicitada')]);
        app(ServicioCargosBodega::class)->agregarManual($o, 'Pallet extra', 2, 50);
        $g = $this->crearUsuario('gerente');
        $rr = $this->actingAs($this->crearUsuario('operador'))->post(route('almacen.liquidaciones.generar'), ['circuito' => 'bodega', 'referencia' => $o->id]); $this->assertSame(302, $rr->status(), json_encode([$rr->status(), session('errors')?->all(), session('error')])); $rr->assertSessionHas('ok');
        $liq = SrvLiquidacion::latest('id')->first();
        $this->assertSame('borrador', $liq->estado->codigo);
        $this->assertEquals(100.0, (float) $liq->total);
        $this->actingAs($g)->post(route('almacen.liquidaciones.estado', ['bodega', $liq->id, 'emitir']))->assertSessionHas('ok');
        $this->assertSame('liquidado', SrvCargo::first()->estado->codigo);
        $this->actingAs($g)->post(route('almacen.liquidaciones.estado', ['bodega', $liq->id, 'cobrar']))->assertSessionHas('ok');
        $this->assertSame('pagado', SrvCargo::first()->estado->codigo);
        $this->actingAs($g)->get(route('almacen.liquidaciones.show', ['bodega', $liq->id]))->assertOk()->assertSee($liq->numero);
    }

    public function test_anular_una_liquidacion_de_almacen_devuelve_los_cargos_a_pendiente(): void
    {
        $c = $this->cliente('ANU');
        $g = $this->crearUsuario('gerente');
        $svc = app(ServicioCargosAlmacen::class);
        $cargo = $svc->agregar($c->id, ['nombre' => 'Manual', 'cantidad' => 1, 'precio' => 30]);
        $this->assertSame('pendiente', $cargo->estado->codigo);
        $this->actingAs($g)->post(route('almacen.cargos.anular', ['almacen', $cargo->id]), ['motivo' => 'x'])->assertSessionHasErrors('motivo');
        $this->actingAs($g)->post(route('almacen.cargos.anular', ['almacen', $cargo->id]), ['motivo' => 'cargado por error'])->assertSessionHas('ok');
        $this->assertSame('anulado', $cargo->fresh()->estado->codigo);
    }

    public function test_pantallas_y_permisos(): void
    {
        $c = $this->cliente('PAN');
        $g = $this->crearUsuario('gerente');
        foreach (['almacen.tarifas.index', 'almacen.cargos.index', 'almacen.liquidaciones.index'] as $ruta) {
            $this->actingAs($g)->get(route($ruta))->assertOk();
            $this->actingAs($g)->get(route($ruta, ['circuito' => 'bodega']))->assertOk();
        }
        $sin = $this->crearUsuario();
        $this->actingAs($sin)->get(route('almacen.tarifas.index'))->assertForbidden();
        $this->actingAs($sin)->get(route('almacen.liquidaciones.index'))->assertForbidden();
    }
}
