<?php

namespace Tests\Feature;

use App\Modulos\Transporte\Modelos\Proveedor;
use App\Modulos\Transporte\Modelos\Tarifa;
use App\Modulos\Transporte\Modelos\TarifaRegla;
use App\Modulos\Transporte\Servicios\CostoTransporte;
use App\Nucleo\Estados\Estado;
use Carbon\Carbon;
use Tests\TestCase;

/** Costo estimado del transporte: las reglas de GEO se contrastan con valores reales de la referencia (tr_hechos_entrega / tr_hechos_recogida). */
class CostoTransporteTest extends TestCase
{
    private const GEO = ['loose_kg' => 0.025, 'bup' => 35.0, 'pmc_entrega' => 35.0, 'minimo_viaje' => 80.0];

    /** Casos reales de MCL: 5 ULD = 175, 1 ULD = 80 (minimo), 3 ULD = 105. */
    public function test_entrega_geo_como_la_referencia(): void
    {
        $c = new CostoTransporte();
        $this->assertSame(175.0, $c->entregaGeo(5, self::GEO));
        $this->assertSame(80.0, $c->entregaGeo(1, self::GEO));
        $this->assertSame(105.0, $c->entregaGeo(3, self::GEO));
    }

    /** Recogida real del 03/11 (RAUL MORA): cinco LOOSE dan 61,23 + 55,73 + 63,13 + 60,90 + 59,48 por linea; BUP vale 35 y el viaje paga al menos 80. */
    public function test_recogida_geo_variable_y_minimo(): void
    {
        $c = new CostoTransporte();
        $r = $c->recogidaGeo([['tipo' => 'LOOSE', 'kg' => 2449], ['tipo' => 'LOOSE', 'kg' => 2229]], self::GEO);
        $this->assertSame([61.23, 55.73], $r['por_linea']);
        $this->assertSame(116.96, $r['total']);
        $this->assertSame(0.0, $r['minimo']);
        $chico = $c->recogidaGeo([['tipo' => 'BUP', 'kg' => 1993, 'unidades' => 1]], self::GEO);
        $this->assertSame([35.0, 45.0, 80.0], [$chico['variable'], $chico['minimo'], $chico['total']]);
    }

    /** COT semanal (tarifa del 19/10): 8.400 fijos, 18 camiones-dia contratados; el 3er camion no usado se descuenta, uno de mas se cobra, menos el descuento semanal. */
    public function test_semana_cot(): void
    {
        $r = ['fijo_semanal' => 8400.0, 'camiones_base' => 3.0, 'camion_adicional_dia' => 466.66, 'viaje_fuera_horario' => 80.0, 'descuento_semanal' => 300.0]
            + ['contratados_1' => 1.0, 'contratados_2' => 2.0, 'contratados_3' => 3.0, 'contratados_4' => 3.0, 'contratados_5' => 3.0, 'contratados_6' => 3.0, 'contratados_7' => 3.0]
            + ['fijos_1' => 0.0, 'fijos_2' => 2.0, 'fijos_3' => 2.0, 'fijos_4' => 2.0, 'fijos_5' => 2.0, 'fijos_6' => 2.0, 'fijos_7' => 2.0];
        $c = new CostoTransporte();
        // Todos los camiones contratados usados y 1 viaje fuera de horario: 8400 + 80 - 300.
        $this->assertSame(8180.0, $c->semanalCot([1 => 1, 2 => 2, 3 => 3, 4 => 3, 5 => 3, 6 => 3, 7 => 3], 1, $r)['total']);
        // El martes solo salen los 2 fijos (3.er camion sin usar) y el jueves sale uno de mas.
        $s = $c->semanalCot([1 => 1, 2 => 2, 3 => 2, 4 => 4, 5 => 3, 6 => 3, 7 => 3], 0, $r);
        $this->assertSame(8100.0, $s['total']);
    }

    /** La tarifa se elige por vigencia y la pantalla calcula con ella. */
    public function test_pantalla_con_tarifa_vigente(): void
    {
        $p = Proveedor::create(['codigo' => 'GEO', 'nombre' => 'GEO Transport', 'cobra' => true, 'estado_id' => Estado::idDe('trp_proveedor', 'activa')]);
        $t = Tarifa::create(['proveedor_id' => $p->id, 'codigo' => 'GEO-2026-10-01', 'modo' => 'viaje', 'vigente_desde' => '2026-10-01', 'estado_id' => Estado::idDe('trp_tarifa', 'activa')]);
        foreach (self::GEO as $clave => $valor) {
            TarifaRegla::create(['tarifa_id' => $t->id, 'clave' => $clave, 'valor' => $valor, 'estado_id' => Estado::idDe('trp_tarifa_regla', 'activa')]);
        }
        $this->assertNull((new CostoTransporte())->reglas('GEO', Carbon::parse('2026-09-30')));
        $this->actingAs($this->crearUsuario('gerente'))->get('/transporte/costos?fecha=2026-12-01&ulds=5')->assertOk()->assertSee('175,00');
    }
}
