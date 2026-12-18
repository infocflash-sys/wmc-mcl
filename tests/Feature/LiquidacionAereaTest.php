<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\LiquidacionAerea;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\ServicioLiquidacionAerea;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Tests\TestCase;

/** LIQUIDACION AEREA: armado, emision con numero y fecha fija, anulacion con destino de cargos y reemplazo, cobros, notas de credito y permisos. */
class LiquidacionAereaTest extends TestCase
{
    /** Cliente, vuelo y dos cargos pendientes (USD 100 y 50). */
    private function escenario(): array
    {
        $cli = Cliente::create(['codigo' => 'LQ' . random_int(100, 999), 'nombre' => 'Cliente liq', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $a = Aerolinea::firstOrCreate(['codigo_iata' => 'LQ'], ['prefijo_awb' => '777', 'nombre' => 'Liq Air', 'estado_id' => Estado::idDe('aerolinea', 'activo')]);
        $v = Vuelo::create(['aerolinea_id' => $a->id, 'numero_vuelo' => 'LQ' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador')]);
        $con = TarifaConcepto::create(['codigo' => 'C' . random_int(1, 99999), 'nombre' => 'Handling', 'unidad' => 'por_kg', 'moneda' => 'USD', 'estado_id' => Estado::idDe('tarifa_concepto', 'activo')]);
        $cargos = array_map(fn ($m) => Cargo::create(['cliente_id' => $cli->id, 'vuelo_id' => $v->id, 'concepto_id' => $con->id, 'unidad' => 'por_kg', 'cantidad' => 1, 'tarifa' => $m,
            'monto' => $m, 'moneda' => 'USD', 'es_activo' => 1, 'estado_id' => Estado::idDe('cargo', 'pendiente')]), [100, 50]);

        return [$cli, $v, $cargos];
    }

    /** Liquidacion emitida lista para usar. */
    private function emitida(): array
    {
        [$cli, $v, $cargos] = $this->escenario();
        $s = app(ServicioLiquidacionAerea::class);
        $l = $s->generar($cli->id, $v->id);
        $s->emitir($l);

        return [$l->fresh(), $cargos, $s, $cli, $v];
    }

    public function test_generar_y_emitir_asigna_numero_y_factura_los_cargos(): void
    {
        [$cli, $v, $cargos] = $this->escenario();
        $s = app(ServicioLiquidacionAerea::class);
        $l = $s->generar($cli->id, $v->id, ['impuesto' => 15]);
        $this->assertSame('borrador', $l->estado->codigo);
        $this->assertSame(165.0, (float) $l->total);
        $this->assertNull($l->numero);
        $s->emitir($l);
        $l->refresh();
        $this->assertSame('emitida', $l->estado->codigo);
        $this->assertMatchesRegularExpression('/^C\d{10}$/', $l->numero);
        $this->assertNotNull($l->emitida_en);
        $this->assertSame('facturado', $cargos[0]->fresh()->estado->codigo);
        $this->expectException(OperacionNoPermitida::class);                 // un cargo no entra en dos liquidaciones
        $s->generar($cli->id, $v->id);
    }

    public function test_la_fecha_de_emision_no_se_puede_cambiar(): void
    {
        [$l] = $this->emitida();
        $error = $this->intentarSql(fn () => \DB::table('aereo_liquidaciones')->where('id', $l->id)->update(['emitida_en' => '2020-01-01 00:00:00']));
        $this->assertNotNull($error);
    }

    public function test_anular_vuelve_a_pendiente_y_la_nueva_reemplaza_a_la_anulada(): void
    {
        [$l, $cargos, $s, $cli, $v] = $this->emitida();
        $s->anular($l, 'error de importe', 'pendiente');
        $this->assertSame('anulada', $l->fresh()->estado->codigo);
        $this->assertSame('pendiente', $cargos[0]->fresh()->estado->codigo);
        $this->assertNull($cargos[0]->fresh()->liquidacion_id);
        $nueva = $s->generar($cli->id, $v->id);
        $this->assertSame($l->id, $nueva->reemplaza_a_id);
        $this->actingAs($this->crearUsuario('operador'))->get(route('aereo.liquidaciones.pendientes'))->assertOk();
    }

    public function test_anular_con_descarte_deja_los_cargos_descartados(): void
    {
        [$l, $cargos, $s] = $this->emitida();
        $s->anular($l, 'no corresponde cobrar', 'descartar');
        $this->assertSame('descartado', $cargos[1]->fresh()->estado->codigo);
    }

    public function test_cobros_cierran_la_liquidacion_y_anularlos_la_reabre(): void
    {
        [$l, , $s] = $this->emitida();
        $c1 = $s->cobrar($l, 100, 'transferencia', 'T1');
        $this->assertSame('emitida', $l->fresh()->estado->codigo);
        $s->cobrar($l->fresh(), 50, 'efectivo', null);
        $this->assertSame('cobrada', $l->fresh()->estado->codigo);
        try {
            $s->anular($l->fresh(), 'quiero anular', 'pendiente');
            $this->fail('No debio anular una cobrada');
        } catch (OperacionNoPermitida) {
        }
        $s->anularCobro($c1, 'cobro mal cargado');
        $this->assertSame('emitida', $l->fresh()->estado->codigo);
        $this->expectException(OperacionNoPermitida::class);                 // no se cobra mas que el saldo
        $s->cobrar($l->fresh(), 500, 'cheque', null);
    }

    public function test_nota_de_credito_baja_el_saldo_y_no_supera_el_total(): void
    {
        [$l, , $s] = $this->emitida();
        $n = $s->notaCredito($l, 40, 'descuento acordado');
        $this->assertMatchesRegularExpression('/^NC-\d+$/', $n->numero);
        $this->assertSame(110.0, $s->saldo($l->fresh()));
        $this->expectException(OperacionNoPermitida::class);
        $s->notaCredito($l->fresh(), 200, 'excede el total');
    }

    public function test_permisos_operador_genera_y_gerente_emite(): void
    {
        [$cli, $v] = $this->escenario();
        $op = $this->crearUsuario('operador');
        $this->actingAs($op)->post(route('aereo.liquidaciones.generar'), ['cliente_id' => $cli->id, 'vuelo_id' => $v->id])->assertRedirect();
        $l = LiquidacionAerea::latest('id')->first();
        $this->actingAs($op)->post(route('aereo.liquidaciones.accion', [$l->id, 'emitir']))->assertForbidden();
        $this->actingAs($this->crearUsuario('gerente'))->post(route('aereo.liquidaciones.accion', [$l->id, 'emitir']));
        $this->assertSame('emitida', $l->fresh()->estado->codigo);
    }
}
