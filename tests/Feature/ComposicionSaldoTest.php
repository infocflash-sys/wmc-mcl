<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\ServicioLiquidacionAerea;
use App\Modulos\CuentaCorriente\Servicios\ComposicionSaldo;
use App\Modulos\CuentaCorriente\Servicios\ServicioRecibos;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** COMPOSICION DEL SALDO: solo lo abierto, lo cancelado al 100 % no aparece, pagos a cuenta restan y el total cierra contra el libro. */
class ComposicionSaldoTest extends TestCase
{
    /** Cliente con facturas emitidas de USD 100 (10/1) y 50 (10/3). */
    private function cliente(): Cliente
    {
        $cli = Cliente::create(['codigo' => 'CP' . random_int(100, 999), 'nombre' => 'Cliente CP' . random_int(1, 9999), 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $a = Aerolinea::firstOrCreate(['codigo_iata' => 'CP'], ['prefijo_awb' => '447', 'nombre' => 'CP Air', 'estado_id' => Estado::idDe('aerolinea', 'activo')]);
        $con = TarifaConcepto::create(['codigo' => 'P' . random_int(1, 99999), 'nombre' => 'Handling', 'unidad' => 'por_kg', 'moneda' => 'USD', 'estado_id' => Estado::idDe('tarifa_concepto', 'activo')]);
        $s = app(ServicioLiquidacionAerea::class);
        foreach ([[100, '2026-01-10'], [50, '2026-03-10']] as [$monto, $fecha]) {
            $v = Vuelo::create(['aerolinea_id' => $a->id, 'numero_vuelo' => 'CP' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
                'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador')]);
            Cargo::create(['cliente_id' => $cli->id, 'vuelo_id' => $v->id, 'concepto_id' => $con->id, 'unidad' => 'por_kg', 'cantidad' => 1, 'tarifa' => $monto, 'monto' => $monto, 'moneda' => 'USD', 'es_activo' => 1, 'estado_id' => Estado::idDe('cargo', 'pendiente')]);
            $s->emitir($s->generar($cli->id, $v->id, ['fecha_comercial' => $fecha]));
        }

        return $cli;
    }

    public function test_lo_cancelado_no_aparece_y_el_total_cierra_con_el_libro(): void
    {
        $cli = $this->cliente();
        $r = app(ServicioRecibos::class);
        $r->emitir($cli->id, '2026-03-15', [['medio' => 'transferencia', 'monto' => 120]], [], true);       // cancela la de 100 y deja 30 de la de 50
        $r->emitir($cli->id, '2026-03-16', [['medio' => 'efectivo', 'monto' => 10]], []);                    // 10 a cuenta
        $c = app(ComposicionSaldo::class)->de($cli->id);
        $this->assertCount(1, $c['abiertas']);                                            // la factura saldada no aparece
        $this->assertSame(30.0, $c['abiertas'][0]['pendiente']);
        $this->assertSame(10.0, (float) $c['a_cuenta']->sum('monto'));
        $this->assertSame(20.0, $c['total']);                                             // 30 - 10
        $this->assertSame(0.0, $c['diferencia']);                                         // coincide con el saldo del libro
    }

    public function test_pantalla_exportaciones_y_permisos(): void
    {
        $cli = $this->cliente();
        $g = $this->crearUsuario('gerente');
        $this->actingAs($g)->get(route('cuenta_corriente.composicion', $cli->id))->assertOk()->assertSee('Facturas abiertas')->assertSee('150,00');
        $this->actingAs($g)->get(route('cuenta_corriente.composicion_exportar', [$cli->id, 'xlsx']))->assertOk();
        $this->actingAs($g)->get(route('cuenta_corriente.composicion_exportar', [$cli->id, 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $op = $this->crearUsuario('operador');
        $this->actingAs($op)->get(route('cuenta_corriente.composicion', $cli->id))->assertOk();
        $this->actingAs($op)->get(route('cuenta_corriente.composicion_exportar', [$cli->id, 'pdf']))->assertForbidden();
    }
}
