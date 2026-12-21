<?php

namespace Tests\Feature;

use App\Modulos\Kpi\Servicios\ServicioKpi;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Tableros KPI de posiciones (ULD/pallets por vuelo) y de skids entregados: agregados por cliente, tipo y destino. */
class KpiPosicionesSkidsTest extends TestCase
{
    /** Agrega por cliente, tipo y destino; el promedio por posicion usa kilos cobrables. */
    public function test_posiciones_agrupan_y_promedian(): void
    {
        $fila = fn (string $uld, string $cli, string $tipo, string $dest, float $chw) => ['id_origen' => $uld, 'uld_numero' => $uld, 'tipo_elemento' => $tipo, 'destino' => $dest, 'fecha_vuelo' => '2026-11-10 10:00:00',
            'kilos_gross' => $chw - 5, 'kilos_chw' => $chw, 'cant_awbs' => 2, 'cant_piezas' => 10, 'cliente_nombre' => $cli];
        DB::table('uld_kpi_posiciones')->insert([$fila('U1', 'IVI', 'PMC', 'BOG', 1000), $fila('U2', 'IVI', 'PAG', 'BOG', 3000), $fila('U3', 'Merflex', 'PMC', 'EZE', 500)]);

        $p = app(ServicioKpi::class)->posiciones('2026-11');
        $this->assertSame(3, $p['total']['posiciones']);
        $this->assertEquals(1500, $p['total']['kg_por_posicion']);
        $this->assertSame(['IVI', 'Merflex'], $p['clientes']->pluck('nombre')->all());
        $this->assertEquals(2000, $p['clientes'][0]['kg_por_posicion']);
        $this->assertSame(2, $p['tipos']->firstWhere('nombre', 'PMC')['posiciones']);
        $this->assertSame(['2026-11'], app(ServicioKpi::class)->mesesDePosiciones()->all());
    }

    /** Skids: total por mes sumando clientes; las pantallas responden y exigen permiso. */
    public function test_skids_y_pantallas(): void
    {
        DB::table('almacen_skid_mensual')->insert([['id_origen' => 'a', 'cliente_nombre' => 'IVI', 'mes' => '2026-11', 'skids' => 552, 'ulds' => 148], ['id_origen' => 'b', 'cliente_nombre' => 'Merflex', 'mes' => '2026-11', 'skids' => 100, 'ulds' => 20]]);
        $s = app(ServicioKpi::class)->skids();
        $this->assertSame([652, 168], [$s['meses'][0]['skids'], $s['meses'][0]['ulds']]);

        $u = $this->crearUsuario('gerente');
        $this->actingAs($u)->get(route('kpi.tablero', 'posiciones'))->assertOk();
        $this->get(route('kpi.tablero', 'skids'))->assertOk()->assertSee('652');
        $this->actingAs($this->crearUsuario())->get(route('kpi.tablero', 'skids'))->assertForbidden();
    }
}
