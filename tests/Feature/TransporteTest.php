<?php

namespace Tests\Feature;

use App\Modulos\Transporte\Modelos\ColaChofer;
use App\Modulos\Transporte\Modelos\Factura;
use App\Modulos\Transporte\Modelos\Llegada;
use App\Modulos\Transporte\Modelos\Proveedor;
use App\Modulos\Transporte\Modelos\Tarifa;
use App\Nucleo\Estados\Estado;
use Database\Seeders\TransporteTerciarizadoSeeder;
use Tests\TestCase;

/** TRANSPORTE: cola de choferes (vence a las 3 h), llegadas, facturas de proveedor (revision y anulacion con motivo), tarifas con vigencia y permisos. */
class TransporteTest extends TestCase
{
    /** Proveedor de prueba con los estados del modulo cargados. */
    private function proveedor(string $codigo = 'COT'): Proveedor
    {
        $this->seed(TransporteTerciarizadoSeeder::class);

        return Proveedor::create(['codigo' => $codigo, 'nombre' => 'Proveedor ' . $codigo, 'estado_id' => Estado::idDe('trp_proveedor', 'activa')]);
    }

    public function test_el_aviso_del_chofer_vence_a_las_3_horas_y_no_se_vincula_vencido(): void
    {
        $p = $this->proveedor();
        $op = $this->crearUsuario('operador');
        $this->actingAs($op)->post(route('transporte.cola.store'), ['proveedor_id' => $p->id])->assertSessionHas('ok');
        $a = ColaChofer::latest('id')->first();
        $this->assertTrue($a->vence_en->equalTo($a->anunciado_en->copy()->addHours(3)));
        $this->assertSame('esperando', $a->estado->codigo);
        $a->update(['anunciado_en' => now()->subHours(4), 'vence_en' => now()->subHour()]);
        $this->actingAs($op)->post(route('transporte.cola.vincular', $a->id), ['orden_entrega_id' => 1])->assertSessionHasErrors();   // la orden no existe
        $this->actingAs($op)->get(route('transporte.cola.index'))->assertOk();                  // abrir la pantalla vence lo que paso de hora
        $this->assertSame('vencida', $a->fresh()->estado->codigo);
    }

    /** El comando programado vence solo los avisos esperando cuya hora paso; uno vigente queda esperando. */
    public function test_el_comando_programado_vence_la_cola(): void
    {
        $p = $this->proveedor();
        $estado = Estado::idDe('trp_cola', 'esperando');
        $viejo = ColaChofer::create(['proveedor_id' => $p->id, 'anunciado_en' => now()->subHours(5), 'vence_en' => now()->subHours(2), 'estado_id' => $estado]);
        $vigente = ColaChofer::create(['proveedor_id' => $p->id, 'anunciado_en' => now(), 'vence_en' => now()->addHours(3), 'estado_id' => $estado]);

        $this->artisan('transporte:vencer-cola')->expectsOutputToContain('vencidas: 1')->assertSuccessful();

        $this->assertSame('vencida', $viejo->fresh()->estado->codigo);
        $this->assertSame('esperando', $vigente->fresh()->estado->codigo);
    }

    public function test_llegada_registrada_y_duplicada_con_motivo(): void
    {
        $p = $this->proveedor();
        $op = $this->crearUsuario('operador');
        $this->actingAs($op)->post(route('transporte.llegadas.store'), ['dia' => '2026-12-10', 'hora' => '08:12', 'proveedor_id' => $p->id, 'equipo' => 'bup'])->assertSessionHas('ok');
        $l = Llegada::latest('id')->first();
        $this->assertSame('manual', $l->origen);
        $this->actingAs($op)->post(route('transporte.llegadas.duplicada', $l->id), ['motivo' => 'x'])->assertSessionHasErrors('motivo');
        $this->actingAs($op)->post(route('transporte.llegadas.duplicada', $l->id), ['motivo' => 'misma llegada dos veces'])->assertSessionHas('ok');
        $this->assertSame('duplicada', $l->fresh()->estado->codigo);
    }

    public function test_factura_sin_dudas_solo_si_cierra_y_no_repite_numero(): void
    {
        $p = $this->proveedor('GEO');
        $op = $this->crearUsuario('operador');
        $datos = ['numero' => '9327', 'proveedor_id' => $p->id, 'tipo_doc' => 'factura', 'fecha' => '2026-10-02', 'total' => '105', 'lineas' => "BUP; Entrega; 2; 35; 70\nLOOSE; Retiro; 1; 35; 35"];
        $this->actingAs($op)->post(route('transporte.facturas.store'), $datos)->assertSessionHas('ok');
        $f = Factura::latest('id')->first();
        $this->assertSame('sin_dudas', $f->estado->codigo);
        $this->assertSame(2, $f->lineas()->count());
        // El mismo numero y proveedor: queda a revisar y apunta a la original.
        $this->actingAs($op)->post(route('transporte.facturas.store'), $datos);
        $dup = Factura::latest('id')->first();
        $this->assertSame('a_revisar', $dup->estado->codigo);
        $this->assertSame($f->id, $dup->duplicada_de_id);
        // Si la suma no cierra con el total, tambien queda a revisar.
        $this->actingAs($op)->post(route('transporte.facturas.store'), array_merge($datos, ['numero' => '9328', 'total' => '200']));
        $this->assertSame('a_revisar', Factura::latest('id')->first()->estado->codigo);
    }

    public function test_confirmar_y_anular_con_permisos_y_motivo(): void
    {
        $p = $this->proveedor();
        $op = $this->crearUsuario('operador');
        $g = $this->crearUsuario('gerente');
        $this->actingAs($op)->post(route('transporte.facturas.store'), ['numero' => '1', 'proveedor_id' => $p->id, 'tipo_doc' => 'factura', 'fecha' => '2026-10-02', 'total' => '50', 'lineas' => 'DO; Entrega; 1; 50; 50']);
        $f = Factura::latest('id')->first();
        $this->actingAs($op)->post(route('transporte.facturas.estado', [$f->id, 'confirmar']))->assertForbidden();        // el operador carga, no aprueba
        $this->actingAs($g)->post(route('transporte.facturas.estado', [$f->id, 'confirmar']))->assertSessionHas('ok');
        $this->assertSame('confirmada', $f->fresh()->estado->codigo);
        $this->actingAs($g)->post(route('transporte.facturas.estado', [$f->id, 'anular']), ['motivo' => 'x'])->assertSessionHasErrors('motivo');
        $this->actingAs($g)->post(route('transporte.facturas.estado', [$f->id, 'anular']), ['motivo' => 'facturada dos veces'])->assertSessionHas('ok');
        $this->assertSame('facturada dos veces', $f->fresh()->motivo_anulacion);
        $this->actingAs($g)->get(route('transporte.facturas.show', $f->id))->assertOk()->assertSee('facturada dos veces');
    }

    public function test_una_tarifa_nueva_cierra_la_anterior(): void
    {
        $p = $this->proveedor();
        $g = $this->crearUsuario('gerente');
        $datos = ['proveedor_id' => $p->id, 'modo' => 'viaje', 'reglas' => "bup=35\nloose_kg=0,025"];
        $this->actingAs($g)->post(route('transporte.tarifas.store'), $datos + ['vigente_desde' => '2026-10-01'])->assertSessionHas('ok');
        $this->actingAs($g)->post(route('transporte.tarifas.store'), $datos + ['vigente_desde' => '2026-11-01'])->assertSessionHas('ok');
        $vieja = Tarifa::where('codigo', 'COT-2026-10-01')->first();
        $this->assertSame('2026-10-31', $vieja->vigente_hasta->toDateString());
        $this->assertEquals(0.025, (float) $vieja->reglas()->where('clave', 'loose_kg')->value('valor'));
        $this->actingAs($g)->post(route('transporte.tarifas.store'), array_merge($datos, ['vigente_desde' => '2026-12-01', 'reglas' => 'sin valores']))->assertSessionHas('error');
    }

    public function test_pantallas_y_permisos(): void
    {
        $this->proveedor();
        $g = $this->crearUsuario('gerente');
        foreach (['transporte.cola.index', 'transporte.llegadas.index', 'transporte.facturas.index', 'transporte.tarifas.index', 'transporte.kpi.index'] as $ruta) {
            $this->actingAs($g)->get(route($ruta))->assertOk();
        }
        $sin = $this->crearUsuario();
        $this->actingAs($sin)->get(route('transporte.facturas.index'))->assertForbidden();
        $this->actingAs($sin)->post(route('transporte.cola.store'))->assertForbidden();
    }
}
