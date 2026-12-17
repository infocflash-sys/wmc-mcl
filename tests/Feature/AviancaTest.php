<?php

namespace Tests\Feature;

use App\Modulos\Avianca\Modelos\AviGuia;
use App\Modulos\Avianca\Modelos\AviVuelo;
use App\Modulos\Avianca\Modelos\Liquidacion;
use App\Modulos\Avianca\Modelos\Tarifa;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** AVIANCA / TAMPA: carga del vuelo, tarifa con vigencia, liquidacion de handling (calculo, congelado, no duplicar), estados y KPI. */
class AviancaTest extends TestCase
{
    /** Cliente con tarifa plana vigente y un vuelo despachado con dos guias (una con pallets) cargado por pantalla. */
    private function escenario(): array
    {
        $c = Cliente::create(['codigo' => 'TAMP', 'nombre' => 'Tampa de prueba', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $g = $this->crearUsuario('gerente');
        $this->actingAs($g)->post(route('avianca.tarifas.store'), ['cliente_id' => $c->id, 'tarifa_kg' => '0.205', 'plazo_dias' => 15, 'vigente_desde' => '2026-01-01'])->assertSessionHasNoErrors();
        $op = $this->crearUsuario('operador');
        $this->actingAs($op)->post(route('avianca.vuelos.store'), ['numero_vuelo' => 'm4100', 'salida_en' => '2026-11-20T08:00', 'destino' => 'BOG'])->assertSessionHasNoErrors();
        $v = AviVuelo::latest('id')->first();
        $this->actingAs($op)->post(route('avianca.vuelos.guia', $v->id), ['awb_numero' => '729-11111111', 'piezas' => 10, 'peso_bruto_kg' => 1000])->assertSessionHas('ok');
        $this->actingAs($op)->post(route('avianca.vuelos.guia', $v->id), ['awb_numero' => '729-22222222', 'piezas' => 5, 'peso_bruto_kg' => 500])->assertSessionHas('ok');
        $this->actingAs($op)->post(route('avianca.vuelos.pallet', $v->id), ['pallet_numero' => 'PAJ1', 'lineas' => "729-11111111 10 990,5\n729-22222222 5 500"])->assertSessionHas('ok');

        return [$c, $v, $g, $op];
    }

    public function test_el_calculo_usa_pallets_si_hay_y_el_bruto_si_no_y_congela_las_lineas(): void
    {
        [$c, $v, $g, $op] = $this->escenario();
        $this->actingAs($op)->post(route('avianca.vuelos.cambiar', [$v->id, 'despachar']))->assertSessionHas('ok');
        $r = $this->actingAs($op)->post(route('avianca.liquidaciones.generar'), ['cliente_id' => $c->id, 'inicio' => '2026-11-16', 'fin' => '2026-11-30']);
        $liq = Liquidacion::latest('id')->first();
        $r->assertRedirect(route('avianca.liquidaciones.show', $liq->id));
        $this->assertSame('borrador', $liq->estado->codigo);
        $this->assertMatchesRegularExpression('/^AV-INV-\d{5}$/', $liq->numero);
        $this->assertEquals(1490.5, (float) $liq->kg_total);                 // 990,5 de pallets + 500
        $this->assertEquals(305.55, (float) $liq->total);                    // 1490,5 x 0,205 = 305,5525 -> por linea: 203,06 + 102,50
        $this->assertSame(2, $liq->lineas()->count());
        // El peso cargado despues no cambia una liquidacion ya generada (queda congelada).
        AviGuia::where('awb_numero', '729-11111111')->update(['peso_bruto_kg' => 9999]);
        $this->assertEquals(305.55, (float) $liq->fresh()->total);
    }

    public function test_un_vuelo_no_se_liquida_dos_veces_y_se_libera_al_anular(): void
    {
        [$c, $v, $g, $op] = $this->escenario();
        $this->actingAs($op)->post(route('avianca.vuelos.cambiar', [$v->id, 'despachar']));
        $datos = ['cliente_id' => $c->id, 'inicio' => '2026-11-16', 'fin' => '2026-11-30'];
        $this->actingAs($op)->post(route('avianca.liquidaciones.generar'), $datos)->assertSessionHas('ok');
        $this->actingAs($op)->post(route('avianca.liquidaciones.generar'), $datos)->assertSessionHas('error');
        $this->actingAs($op)->post(route('avianca.vuelos.cambiar', [$v->id, 'reabrir']), ['motivo' => 'quiero cambiarlo'])->assertSessionHas('error');
        $liq = Liquidacion::latest('id')->first();
        $this->actingAs($g)->post(route('avianca.liquidaciones.estado', [$liq->id, 'anular']), ['motivo' => 'generada por error'])->assertSessionHas('ok');
        $this->actingAs($op)->post(route('avianca.liquidaciones.generar'), $datos)->assertSessionHas('ok');
    }

    public function test_circuito_de_estados_exige_motivo_y_la_emitida_queda_fija(): void
    {
        [$c, $v, $g, $op] = $this->escenario();
        $this->actingAs($op)->post(route('avianca.vuelos.cambiar', [$v->id, 'despachar']));
        $this->actingAs($op)->post(route('avianca.liquidaciones.generar'), ['cliente_id' => $c->id, 'inicio' => '2026-11-16', 'fin' => '2026-11-30']);
        $liq = Liquidacion::latest('id')->first();
        $this->actingAs($op)->post(route('avianca.liquidaciones.estado', [$liq->id, 'revisar']))->assertForbidden();   // solo aprueba el gerente
        $this->actingAs($op)->post(route('avianca.liquidaciones.cargo', $liq->id), ['descripcion' => 'Tambores', 'cantidad' => 10, 'tarifa' => 0.205])->assertSessionHas('ok');
        $this->assertEquals(307.60, (float) $liq->fresh()->total);
        $linea = $liq->lineas()->first();
        $this->actingAs($op)->post(route('avianca.liquidaciones.excluir', [$liq->id, $linea->id]), ['motivo' => 'x'])->assertSessionHasErrors('motivo');
        $this->actingAs($g)->post(route('avianca.liquidaciones.estado', [$liq->id, 'revisar']))->assertSessionHas('ok');
        $this->actingAs($op)->post(route('avianca.liquidaciones.cargo', $liq->id), ['descripcion' => 'Otro', 'cantidad' => 1, 'tarifa' => 1])->assertSessionHas('error');   // ya no es borrador
        $this->actingAs($g)->post(route('avianca.liquidaciones.estado', [$liq->id, 'emitir']))->assertSessionHas('ok');
        $this->assertNotNull($liq->fresh()->emitida_el);
        $this->actingAs($g)->post(route('avianca.liquidaciones.estado', [$liq->id, 'anular']), ['motivo' => 'x'])->assertSessionHasErrors('motivo');
        $this->actingAs($g)->get(route('avianca.liquidaciones.show', $liq->id))->assertOk()->assertSee($liq->numero);
        $this->actingAs($g)->get(route('avianca.liquidaciones.index'))->assertOk();
    }

    public function test_tarifa_nueva_reemplaza_a_la_anterior_y_sin_tarifa_no_se_liquida(): void
    {
        [$c, $v, $g, $op] = $this->escenario();
        $this->actingAs($g)->post(route('avianca.tarifas.store'), ['cliente_id' => $c->id, 'tarifa_kg' => '0.25', 'plazo_dias' => 30, 'vigente_desde' => '2026-12-01'])->assertSessionHas('ok');
        $this->assertSame(1, Tarifa::where('cliente_id', $c->id)->whereHas('estado', fn ($e) => $e->where('codigo', 'vigente'))->count());
        $this->assertSame('reemplazada', Tarifa::where('cliente_id', $c->id)->orderBy('id')->first()->estado->codigo);
        $otro = Cliente::create(['codigo' => 'SIN', 'nombre' => 'Sin tarifa', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $this->actingAs($op)->post(route('avianca.vuelos.cambiar', [$v->id, 'despachar']));
        $this->actingAs($op)->post(route('avianca.liquidaciones.generar'), ['cliente_id' => $otro->id, 'inicio' => '2026-11-16', 'fin' => '2026-11-30'])->assertSessionHas('error');
        $this->actingAs($op)->post(route('avianca.tarifas.store'), ['cliente_id' => $c->id, 'tarifa_kg' => '1', 'plazo_dias' => 1, 'vigente_desde' => '2026-12-01'])->assertForbidden();
    }

    public function test_pantallas_de_vuelos_y_kpi_responden(): void
    {
        [$c, $v, $g, $op] = $this->escenario();
        $this->actingAs($op)->get(route('avianca.vuelos.index'))->assertOk()->assertSee('M4100');
        $this->actingAs($op)->get(route('avianca.vuelos.show', $v->id))->assertOk()->assertSee('729-11111111');
        $this->actingAs($g)->get(route('avianca.tarifas.index'))->assertOk();
        foreach (['index' => [], 'tablero' => ['tiempos'], 'tablero.m' => ['metas'], 'tablero.c' => ['costos']] as $k => $p) {
            $ruta = str_starts_with($k, 'tablero') ? 'kpi.tablero' : 'kpi.index';
            $this->actingAs($op)->get(route($ruta, $p))->assertOk();
        }
        $this->actingAs($this->crearUsuario())->get(route('kpi.index'))->assertForbidden();
    }
}
