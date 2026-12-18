<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\ServicioLiquidacionAerea;
use App\Modulos\CuentaCorriente\Correo\AvisoSaldos;
use App\Modulos\CuentaCorriente\Modelos\AlertaDestinatario;
use App\Modulos\CuentaCorriente\Modelos\AlertaRegla;
use App\Modulos\CuentaCorriente\Servicios\ServicioAlertas;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** ALERTAS DE SALDO: condiciones, envio por mail, no repetir avisos, calendario (diaria/semanal/mensual), destinatarios sin borrar, pantallas y permisos. */
class AlertasSaldoTest extends TestCase
{
    /** Cliente con una factura emitida de USD 150 vencida (fecha comercial vieja), sin pagos. */
    private function cliente(): Cliente
    {
        $cli = Cliente::create(['codigo' => 'AL' . random_int(100, 999), 'nombre' => 'Cliente AL' . random_int(1, 9999), 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $a = Aerolinea::firstOrCreate(['codigo_iata' => 'AL'], ['prefijo_awb' => '446', 'nombre' => 'AL Air', 'estado_id' => Estado::idDe('aerolinea', 'activo')]);
        $con = TarifaConcepto::create(['codigo' => 'A' . random_int(1, 99999), 'nombre' => 'Handling', 'unidad' => 'por_kg', 'moneda' => 'USD', 'estado_id' => Estado::idDe('tarifa_concepto', 'activo')]);
        $v = Vuelo::create(['aerolinea_id' => $a->id, 'numero_vuelo' => 'AL' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador')]);
        Cargo::create(['cliente_id' => $cli->id, 'vuelo_id' => $v->id, 'concepto_id' => $con->id, 'unidad' => 'por_kg', 'cantidad' => 1, 'tarifa' => 150, 'monto' => 150, 'moneda' => 'USD', 'es_activo' => 1, 'estado_id' => Estado::idDe('cargo', 'pendiente')]);
        $s = app(ServicioLiquidacionAerea::class);
        $liq = $s->generar($cli->id, $v->id, ['fecha_comercial' => '2026-01-10']);
        $s->emitir($liq);
        $liq->fresh()->update(['vence_el' => '2026-01-20']);                              // vencida hace meses

        return $cli;
    }

    /** Regla sobre un cliente con un destinatario activo. */
    private function regla(Cliente $cli, array $o = []): AlertaRegla
    {
        $r = AlertaRegla::create($o + ['nombre' => 'Saldo alto', 'condicion' => 'saldo_supera', 'umbral' => 100, 'cliente_id' => $cli->id, 'frecuencia' => 'diaria', 'hora' => '08:00',
            'reaviso_dias' => 0, 'solo_si_hay' => true, 'adjuntar_excel' => true, 'estado_id' => Estado::idDe('cc_alerta_regla', 'activa')]);
        AlertaDestinatario::create(['regla_id' => $r->id, 'email' => 'cobranzas@ejemplo.com', 'estado_id' => Estado::idDe('cc_alerta_destinatario', 'activo')]);

        return $r;
    }

    public function test_envia_mail_con_los_clientes_que_cumplen_y_deja_bitacora(): void
    {
        Mail::fake();
        $cli = $this->cliente();
        $envio = app(ServicioAlertas::class)->ejecutar($this->regla($cli));
        $this->assertTrue($envio->estaEn('enviado'));
        $this->assertSame(1, $envio->clientes);
        $this->assertSame(150.0, (float) $envio->importe);
        Mail::assertSent(AvisoSaldos::class, fn ($m) => $m->hasTo('cobranzas@ejemplo.com') && $m->filas->count() === 1);
        $this->assertSame($cli->id, $envio->incluidos()->first()->cliente_id);
    }

    public function test_umbral_no_alcanzado_no_envia_y_lo_registra(): void
    {
        Mail::fake();
        $envio = app(ServicioAlertas::class)->ejecutar($this->regla($this->cliente(), ['umbral' => 500]));
        $this->assertTrue($envio->estaEn('sin_coincidencias'));
        Mail::assertNothingSent();
    }

    public function test_condiciones_vencido_dias_de_atraso_y_sin_pago(): void
    {
        $cli = $this->cliente();
        $s = app(ServicioAlertas::class);
        Mail::fake();
        foreach (['vencido_supera' => 100, 'dias_atraso_supera' => 30, 'sin_pago_dias' => 30] as $cond => $umbral) {
            $e = $s->ejecutar($this->regla($cli, ['nombre' => $cond, 'condicion' => $cond, 'umbral' => $umbral]));
            $this->assertTrue($e->estaEn('enviado'), $cond);
        }
    }

    public function test_no_repite_al_mismo_cliente_dentro_de_los_dias_de_reaviso(): void
    {
        Mail::fake();
        $r = $this->regla($this->cliente(), ['reaviso_dias' => 7]);
        $s = app(ServicioAlertas::class);
        $this->assertTrue($s->ejecutar($r)->estaEn('enviado'));
        $this->assertTrue($s->ejecutar($r->fresh())->estaEn('sin_coincidencias'));       // ya se aviso hace menos de 7 dias
        $this->assertTrue($s->ejecutar($r->fresh(), true)->estaEn('enviado'));            // el envio manual siempre sale
    }

    public function test_sin_destinatarios_activos_queda_como_error(): void
    {
        Mail::fake();
        $r = $this->regla($this->cliente());
        $r->destinatarios()->first()->cambiarEstado('inactivo', 'prueba');
        $this->assertTrue(app(ServicioAlertas::class)->ejecutar($r)->estaEn('error'));
    }

    public function test_calendario_diaria_semanal_y_mensual_una_vez_por_dia(): void
    {
        $r = $this->regla($this->cliente());
        $s = app(ServicioAlertas::class);
        $lunes = Carbon::parse('2026-12-21 09:00');                                       // lunes
        $this->assertFalse($s->toca($r, Carbon::parse('2026-12-21 07:00')));              // antes de la hora
        $this->assertTrue($s->toca($r, $lunes));
        $r->update(['ultimo_envio_en' => $lunes]);
        $this->assertFalse($s->toca($r->fresh(), $lunes->copy()->addHours(2)));           // ya salio hoy
        $this->assertTrue($s->toca($r->fresh(), $lunes->copy()->addDay()));               // manana vuelve a tocar
        $r->update(['frecuencia' => 'semanal', 'dias_semana' => '1,3', 'ultimo_envio_en' => null]);
        $this->assertTrue($s->toca($r->fresh(), $lunes));
        $this->assertFalse($s->toca($r->fresh(), $lunes->copy()->addDay()));              // martes no
        $r->update(['frecuencia' => 'mensual', 'dia_mes' => 21]);
        $this->assertTrue($s->toca($r->fresh(), $lunes));
        $this->assertFalse($s->toca($r->fresh(), $lunes->copy()->addDay()));
    }

    public function test_pantallas_alta_edicion_pausa_y_permisos(): void
    {
        Mail::fake();
        $cli = $this->cliente();
        $g = $this->crearUsuario('gerente');
        $datos = ['nombre' => 'Mora fuerte', 'condicion' => 'saldo_supera', 'umbral' => '100', 'cliente_id' => $cli->id, 'frecuencia' => 'semanal', 'dias_semana' => ['1', '4'], 'hora' => '07:30',
            'reaviso_dias' => '3', 'solo_si_hay' => '1', 'emails' => "a@ejemplo.com\nb@ejemplo.com"];
        $this->actingAs($g)->get(route('alertas_saldo.create'))->assertOk()->assertSee('Qué avisar');
        $this->actingAs($g)->post(route('alertas_saldo.store'), $datos)->assertRedirect(route('alertas_saldo.index'));
        $r = AlertaRegla::where('nombre', 'Mora fuerte')->firstOrFail();
        $this->assertSame('1,4', $r->dias_semana);
        $this->assertSame(2, $r->destinatarios()->count());
        $this->actingAs($g)->post(route('alertas_saldo.store'), ['emails' => 'no-es-mail'] + $datos)->assertSessionHasErrors('emails');
        $this->actingAs($g)->post(route('alertas_saldo.update', $r->id), ['emails' => 'a@ejemplo.com'] + $datos)->assertRedirect();
        $this->assertSame(1, $r->destinatarios()->whereHas('estado', fn ($e) => $e->where('codigo', 'activo'))->count());   // b quedo inactivo, no borrado
        $this->assertSame(2, $r->destinatarios()->count());
        $this->actingAs($g)->get(route('alertas_saldo.index'))->assertOk()->assertSee('Mora fuerte');
        $this->actingAs($g)->post(route('alertas_saldo.enviar', $r->id))->assertSessionHas('ok');
        $this->actingAs($g)->get(route('alertas_saldo.envios', $r->id))->assertOk()->assertSee('Manual');
        $this->actingAs($g)->post(route('alertas_saldo.estado', $r->id), ['motivo' => 'pausa de prueba'])->assertSessionHasNoErrors();
        $this->assertTrue($r->fresh()->estaEn('pausada'));
        $this->assertCount(0, app(ServicioAlertas::class)->pendientes(Carbon::parse('2026-12-21 09:00')));   // una pausada no se programa
        $op = $this->crearUsuario('operador');
        $this->actingAs($op)->get(route('alertas_saldo.index'))->assertForbidden();
        $this->actingAs($op)->post(route('alertas_saldo.enviar', $r->id))->assertForbidden();
    }
}
