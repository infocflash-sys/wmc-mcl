<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\LiquidacionAerea;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\ServicioLiquidacionAerea;
use App\Modulos\CuentaCorriente\Servicios\LibroCuentaCorriente;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** CUENTA CORRIENTE: bitacora cronologica con Debe, Haber y Saldo corrido, saldo inicial por fecha, anuladas sin efecto, saldos de todos, exportaciones y permisos. */
class CuentaCorrienteTest extends TestCase
{
    /** Cliente con dos liquidaciones emitidas (USD 100 el 2026-01-10 y USD 50 el 2026-03-10), un cobro de 40 y una nota de credito de 10. */
    private function cliente(): Cliente
    {
        $cli = Cliente::create(['codigo' => 'CC' . random_int(100, 999), 'nombre' => 'Cliente CC', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $a = Aerolinea::firstOrCreate(['codigo_iata' => 'CC'], ['prefijo_awb' => '444', 'nombre' => 'CC Air', 'estado_id' => Estado::idDe('aerolinea', 'activo')]);
        $con = TarifaConcepto::create(['codigo' => 'K' . random_int(1, 99999), 'nombre' => 'Handling', 'unidad' => 'por_kg', 'moneda' => 'USD', 'estado_id' => Estado::idDe('tarifa_concepto', 'activo')]);
        $s = app(ServicioLiquidacionAerea::class);
        $primera = null;
        foreach ([[100, '2026-01-10'], [50, '2026-03-10']] as [$monto, $fecha]) {
            $v = Vuelo::create(['aerolinea_id' => $a->id, 'numero_vuelo' => 'CC' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
                'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador')]);
            Cargo::create(['cliente_id' => $cli->id, 'vuelo_id' => $v->id, 'concepto_id' => $con->id, 'unidad' => 'por_kg', 'cantidad' => 1, 'tarifa' => $monto, 'monto' => $monto, 'moneda' => 'USD', 'es_activo' => 1, 'estado_id' => Estado::idDe('cargo', 'pendiente')]);
            $l = $s->generar($cli->id, $v->id, ['fecha_comercial' => $fecha]);
            $s->emitir($l);
            $primera ??= $l->fresh();
        }
        $s->cobrar($primera, 40, 'transferencia', 'T-1', '2026-02-01');
        $s->notaCredito($primera->fresh(), 10, 'descuento acordado');

        return $cli;
    }

    public function test_libro_con_saldo_corrido_y_saldo_inicial_desde_una_fecha(): void
    {
        $cli = $this->cliente();
        $libro = app(LibroCuentaCorriente::class);
        $todo = $libro->libro($cli->id);
        $this->assertSame(0.0, $todo['saldo_inicial']);                                   // sin fecha: desde el inicio de los tiempos
        $this->assertSame(150.0, $todo['total_debe']);
        $this->assertSame(50.0, $todo['total_haber']);                                    // cobro 40 + nota 10
        $this->assertSame(100.0, $todo['saldo_final']);
        $this->assertSame([100.0, 60.0, 110.0], $todo['filas']->where('tipo', '!=', 'Nota de crédito')->pluck('saldo')->all());   // factura, cobro, factura 2
        $this->assertSame('Factura', $todo['filas'][0]['tipo']);                          // orden cronologico
        $desde = $libro->libro($cli->id, '2026-03-01');                                   // saldo inicial = todo lo anterior al 1/3
        $this->assertSame(60.0, $desde['saldo_inicial']);
        $this->assertSame(100.0, $desde['saldo_final']);                                  // el cierre no depende de la fecha de inicio
        $this->assertCount(2, $desde['filas']);                                          // la factura del 10/3 y la nota de credito (de hoy)
    }

    public function test_una_liquidacion_anulada_se_muestra_pero_no_mueve_el_saldo(): void
    {
        $cli = $this->cliente();
        $liq = LiquidacionAerea::where('cliente_id', $cli->id)->orderByDesc('id')->first();
        app(ServicioLiquidacionAerea::class)->anular($liq, 'error de carga', 'pendiente');
        $libro = app(LibroCuentaCorriente::class)->libro($cli->id);
        $this->assertSame(50.0, $libro['saldo_final']);                                   // 100 - 40 - 10
        $this->assertTrue($libro['filas']->contains(fn ($f) => $f['anulado'] && str_contains($f['detalle'], 'ANULADA')));
    }

    public function test_pantallas_exportaciones_y_permisos(): void
    {
        $cli = $this->cliente();
        $op = $this->crearUsuario('operador');
        $this->actingAs($op)->get(route('cuenta_corriente.index'))->assertOk()->assertSee('Cliente CC');
        $this->actingAs($op)->get(route('cuenta_corriente.show', $cli->id) . '?desde=2026-03-01')->assertOk()->assertSee('Saldo inicial')->assertSee('60,00');
        $this->actingAs($op)->get(route('cuenta_corriente.exportar_libro', [$cli->id, 'xlsx']))->assertForbidden();          // el operador ve, no exporta
        $g = $this->crearUsuario('gerente');
        $x = $this->actingAs($g)->get(route('cuenta_corriente.exportar_libro', [$cli->id, 'xlsx']));
        $x->assertOk();
        $this->assertStringContainsString('spreadsheetml', $x->headers->get('content-type'));
        $p = $this->actingAs($g)->get(route('cuenta_corriente.exportar_libro', [$cli->id, 'pdf']));
        $p->assertOk();
        $this->assertSame('application/pdf', $p->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $p->getContent());
        $this->actingAs($g)->get(route('cuenta_corriente.exportar_saldos', 'xlsx'))->assertOk();
        $this->assertStringStartsWith('%PDF', $this->actingAs($g)->get(route('cuenta_corriente.exportar_saldos', 'pdf'))->getContent());
        $this->actingAs($g)->get(route('cuenta_corriente.show', $cli->id) . '?desde=1970-01-01')->assertSessionHasErrors('desde');   // fecha centinela
    }

    public function test_el_cliente_de_prueba_no_aparece_en_los_saldos_y_el_externo_no_entra(): void
    {
        $cli = $this->cliente();
        $cli->update(['es_prueba' => true]);
        $this->assertNull(app(LibroCuentaCorriente::class)->saldos()->firstWhere('cliente_id', $cli->id));
        $ext = \App\Modulos\Administracion\Modelos\Usuario::create(['nombre' => 'Externo', 'email' => 'externo@cliente.test', 'clave' => 'clave-de-prueba-1', 'cliente_id' => $cli->id, 'estado_id' => Estado::idDe('usuario', 'activo')]);
        $ext->asignarRol(\App\Modulos\Administracion\Modelos\Rol::where('codigo', 'cliente')->firstOrFail());
        $this->actingAs($ext)->get(route('cuenta_corriente.index'))->assertForbidden();
    }
}
