<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\LiquidacionAerea;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\ServicioLiquidacionAerea;
use App\Modulos\CuentaCorriente\Modelos\Recibo;
use App\Modulos\CuentaCorriente\Servicios\LibroCuentaCorriente;
use App\Modulos\CuentaCorriente\Servicios\ServicioRecibos;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Tests\TestCase;

/** COBRANZA: recibos con medios de pago, imputacion automatica o manual, pago a cuenta, anulacion que restituye el saldo, pantallas y permisos. */
class RecibosCobranzaTest extends TestCase
{
    /** Cliente con dos facturas emitidas: USD 100 (10/1) y USD 50 (10/3), sin ningun cobro. */
    private function cliente(): Cliente
    {
        $cli = Cliente::create(['codigo' => 'RB' . random_int(100, 999), 'nombre' => 'Cliente RB' . random_int(1, 9999), 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $a = Aerolinea::firstOrCreate(['codigo_iata' => 'RB'], ['prefijo_awb' => '445', 'nombre' => 'RB Air', 'estado_id' => Estado::idDe('aerolinea', 'activo')]);
        $con = TarifaConcepto::create(['codigo' => 'R' . random_int(1, 99999), 'nombre' => 'Handling', 'unidad' => 'por_kg', 'moneda' => 'USD', 'estado_id' => Estado::idDe('tarifa_concepto', 'activo')]);
        $s = app(ServicioLiquidacionAerea::class);
        foreach ([[100, '2026-01-10'], [50, '2026-03-10']] as [$monto, $fecha]) {
            $v = Vuelo::create(['aerolinea_id' => $a->id, 'numero_vuelo' => 'RB' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
                'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador')]);
            Cargo::create(['cliente_id' => $cli->id, 'vuelo_id' => $v->id, 'concepto_id' => $con->id, 'unidad' => 'por_kg', 'cantidad' => 1, 'tarifa' => $monto, 'monto' => $monto, 'moneda' => 'USD', 'es_activo' => 1, 'estado_id' => Estado::idDe('cargo', 'pendiente')]);
            $s->emitir($s->generar($cli->id, $v->id, ['fecha_comercial' => $fecha]));
        }

        return $cli;
    }

    /** Saldo de la cuenta corriente del cliente. */
    private function saldo(Cliente $c): float
    {
        return app(LibroCuentaCorriente::class)->libro($c->id)['saldo_final'];
    }

    public function test_recibo_automatico_cancela_las_facturas_mas_antiguas_y_baja_el_saldo(): void
    {
        $cli = $this->cliente();
        $r = app(ServicioRecibos::class)->emitir($cli->id, '2026-03-15', [['medio' => 'transferencia', 'monto' => 120, 'referencia' => 'OP-9']], [], true);
        $this->assertSame(30.0, $this->saldo($cli));                                       // 150 - 120
        $liqs = LiquidacionAerea::withoutGlobalScopes()->where('cliente_id', $cli->id)->orderBy('fecha_comercial')->get();
        $this->assertTrue($liqs[0]->estaEn('cobrada'));                                    // la mas antigua se cubre entera
        $this->assertTrue($liqs[1]->estaEn('emitida'));                                    // la otra queda con saldo 30
        $this->assertSame(2, $r->imputaciones->count());
        $fila = app(LibroCuentaCorriente::class)->libro($cli->id)['filas']->firstWhere('tipo', 'Recibo');
        $this->assertSame(120.0, $fila['haber']);
        $this->assertStringContainsString('OP-9', $fila['detalle']);
    }

    public function test_pago_a_cuenta_baja_el_saldo_sin_tocar_las_facturas(): void
    {
        $cli = $this->cliente();
        $r = app(ServicioRecibos::class)->emitir($cli->id, '2026-03-15', [['medio' => 'cheque', 'monto' => 40, 'referencia' => 'CH-1'], ['medio' => 'efectivo', 'monto' => 10]], []);
        $this->assertSame(100.0, $this->saldo($cli));
        $this->assertSame(50.0, $r->aCuenta());
        $this->assertSame(0, LiquidacionAerea::withoutGlobalScopes()->where('cliente_id', $cli->id)->whereHas('estado', fn ($e) => $e->where('codigo', 'cobrada'))->count());
    }

    public function test_no_se_puede_imputar_de_mas_ni_a_facturas_ajenas(): void
    {
        $cli = $this->cliente();
        $otro = $this->cliente();
        $liq = LiquidacionAerea::withoutGlobalScopes()->where('cliente_id', $cli->id)->first();
        $ajena = LiquidacionAerea::withoutGlobalScopes()->where('cliente_id', $otro->id)->first();
        $s = app(ServicioRecibos::class);
        try {
            $s->emitir($cli->id, '2026-03-15', [['medio' => 'efectivo', 'monto' => 10]], [$liq->id => 20]);
            $this->fail('Debio rechazar imputar mas que el total del recibo');
        } catch (OperacionNoPermitida $e) {
            $this->assertStringContainsString('supera', $e->getMessage());
        }
        $this->expectException(OperacionNoPermitida::class);
        $s->emitir($cli->id, '2026-03-15', [['medio' => 'efectivo', 'monto' => 10]], [$ajena->id => 10]);
    }

    public function test_anular_el_recibo_restituye_el_saldo_y_reabre_las_facturas(): void
    {
        $cli = $this->cliente();
        $s = app(ServicioRecibos::class);
        $r = $s->emitir($cli->id, '2026-03-15', [['medio' => 'transferencia', 'monto' => 100]], [], true);
        $this->assertSame(50.0, $this->saldo($cli));
        $s->anular($r, 'recibo emitido por error');
        $this->assertSame(150.0, $this->saldo($cli));
        $this->assertSame(0, LiquidacionAerea::withoutGlobalScopes()->where('cliente_id', $cli->id)->whereHas('estado', fn ($e) => $e->where('codigo', 'cobrada'))->count());
        $fila = app(LibroCuentaCorriente::class)->libro($cli->id)['filas']->firstWhere('tipo', 'Recibo');
        $this->assertTrue($fila['anulado']);                                               // queda como rastro, sin mover el saldo
        $this->assertTrue($r->fresh()->estaEn('anulado'));
    }

    public function test_pantallas_emision_ficha_anulacion_y_permisos(): void
    {
        $cli = $this->cliente();
        $gerente = $this->crearUsuario('gerente');
        $this->actingAs($gerente)->get(route('cuenta_corriente.recibos.create', $cli->id))->assertOk()->assertSee('Imputación a facturas');
        $this->actingAs($gerente)->post(route('cuenta_corriente.recibos.store', $cli->id), ['fecha' => '2026-03-15', 'auto' => 1, 'pagos' => [['medio' => 'transferencia', 'monto' => '60', 'referencia' => 'T-7']]])->assertRedirect();
        $r = Recibo::withoutGlobalScopes()->where('cliente_id', $cli->id)->firstOrFail();
        $this->actingAs($gerente)->get(route('cuenta_corriente.recibos.show', $r->id))->assertOk()->assertSee($r->numero);
        $this->actingAs($gerente)->get(route('cuenta_corriente.show', $cli->id))->assertOk()->assertSee('Registrar recibo')->assertSee($r->numero);
        $this->actingAs($gerente)->post(route('cuenta_corriente.recibos.store', $cli->id), ['fecha' => '2026-03-15', 'pagos' => [['medio' => 'efectivo', 'monto' => '0']]])->assertSessionHasErrors('recibo');
        $this->actingAs($gerente)->post(route('cuenta_corriente.recibos.anular', $r->id), ['motivo' => 'x'])->assertSessionHasErrors('motivo');
        $this->actingAs($gerente)->post(route('cuenta_corriente.recibos.anular', $r->id), ['motivo' => 'monto mal cargado'])->assertSessionHasNoErrors();
        $this->assertTrue($r->fresh()->estaEn('anulado'));
        $op = $this->crearUsuario('operador');
        $this->actingAs($op)->get(route('cuenta_corriente.recibos.create', $cli->id))->assertForbidden();
        $this->actingAs($op)->post(route('cuenta_corriente.recibos.anular', $r->id), ['motivo' => 'intento'])->assertForbidden();
    }

    public function test_todas_las_pantallas_cargan_el_aviso_de_espera(): void
    {
        $this->actingAs($this->crearUsuario('gerente'))->get(route('cuenta_corriente.index'))->assertOk()->assertSee('js/espera.js', false);
        $this->assertStringContainsString('Actualizando Datos... Espere por Favor', file_get_contents(public_path('js/espera.js')));
    }
}
