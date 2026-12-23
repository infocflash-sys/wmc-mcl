<?php

namespace Tests\Feature;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Modulos\Ventas\Servicios\ServicioVentas;
use App\Nucleo\Estados\Estado;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** PANEL DE VENTAS: acceso por permiso y reglas de calculo (solo emitidas suman; borradores y anuladas aparte; solo USD). */
class VentasTest extends TestCase
{
    /** Cliente de prueba. */
    private function cliente(string $nombre): Cliente
    {
        return Cliente::create(['codigo' => 'VT' . random_int(1000, 9999), 'nombre' => $nombre, 'estado_id' => Estado::idDe('cliente', 'activo')]);
    }

    /** Inserta una liquidacion aerea con el estado y la moneda pedidos (directo en la tabla: aqui solo importa el importe). */
    private function liquidacion(Cliente $c, string $estado, float $total, string $fecha, string $moneda = 'USD'): void
    {
        DB::table('aereo_liquidaciones')->insert(['numero' => 'VT' . uniqid(), 'cliente_id' => $c->id, 'subtotal' => $total, 'total' => $total, 'moneda' => $moneda, 'fecha_comercial' => $fecha,
            'estado_id' => Estado::idDe('aereo_liquidacion', $estado), 'created_at' => now(), 'updated_at' => now()]);
    }

    /** El panel exige el permiso: el gerente entra y el operador no. */
    public function test_solo_entra_quien_tiene_el_permiso(): void
    {
        $this->actingAs($this->crearUsuario('gerente'))->get('/ventas')->assertOk()->assertSee('Facturado');
        $this->actingAs($this->crearUsuario('operador'))->get('/ventas')->assertForbidden();
    }

    /** Suman las emitidas; el borrador va a "por emitir", la anulada aparte y la otra moneda no se mezcla. */
    public function test_solo_suma_lo_emitido_en_dolares(): void
    {
        $a = $this->cliente('Cliente Uno');
        $b = $this->cliente('Cliente Dos');
        $this->liquidacion($a, 'emitida', 1000, '2026-05-10');
        $this->liquidacion($a, 'cobrada', 500, '2026-06-10');
        $this->liquidacion($b, 'emitida', 250, '2026-06-20');
        $this->liquidacion($b, 'borrador', 400, '2026-06-21');
        $this->liquidacion($b, 'anulada', 300, '2026-06-22');
        $this->liquidacion($b, 'emitida', 9999, '2026-06-23', 'EUR');

        $r = app(ServicioVentas::class)->resumen(2026);

        $this->assertSame(1750.0, $r['total']);
        $this->assertSame(3, $r['cantidad']);
        $this->assertSame(500.0, $r['cobrado']);
        $this->assertSame(['n' => 1, 'total' => 300.0], $r['anuladas']);
        $this->assertSame(400.0, $r['por_emitir']['total']);
        $this->assertSame(1, $r['otras_monedas']);
        $this->assertSame('Cliente Uno', $r['clientes']['top']->first()['cliente']);
        $this->assertEqualsWithDelta(85.71, $r['clientes']['top']->first()['pct'], 0.01);
    }

    /** El mes en curso no se compara (estaria incompleto y mostraria una caida falsa); se compara el ultimo mes completo. */
    public function test_la_comparacion_ignora_el_mes_en_curso(): void
    {
        $c = $this->cliente('Cliente Tres');
        $anterior = now()->subMonths(2)->startOfMonth()->addDays(3)->format('Y-m-d');
        $ultimo = now()->subMonth()->startOfMonth()->addDays(3)->format('Y-m-d');
        $this->liquidacion($c, 'emitida', 100, $anterior);
        $this->liquidacion($c, 'emitida', 150, $ultimo);
        $this->liquidacion($c, 'emitida', 5, now()->format('Y-m-d'));

        $cmp = app(ServicioVentas::class)->resumen(null)['comparacion'];

        $this->assertSame(150.0, $cmp['total']);
        $this->assertSame(100.0, $cmp['anterior']);
        $this->assertEqualsWithDelta(50.0, $cmp['variacion'], 0.01);
    }
}
