<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\ClienteFacturacion;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\ServicioAjustesCargos;
use App\Modulos\Aereo\Servicios\ServicioCargos;
use App\Modulos\Aereo\Servicios\ServicioTarifario;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Carbon\Carbon;
use Tests\TestCase;

/** MOTOR DE CARGOS, reglas de la produccion: tipo de carga, grupos con all-in, pallets, clientes hibridos AV y ajustes manuales. */
class CargosReglasTest extends TestCase
{
    /** Concepto con sus reglas. */
    private function concepto(string $cod, string $unidad, array $reglas): TarifaConcepto
    {
        return TarifaConcepto::create(['codigo' => $cod . random_int(1, 99999), 'nombre' => $cod, 'unidad' => $unidad, 'moneda' => 'USD', 'estado_id' => Estado::idDe('tarifa_concepto', 'activo')] + $reglas);
    }

    /** Guia de un cliente con la aerolinea y el tipo de carga indicados. */
    private function guia(Cliente $cli, string $aerolinea, ?string $tipo, array $fact = []): Guia
    {
        ClienteFacturacion::create(['cliente_id' => $cli->id, 'cargos_automaticos' => true, 'base_peso' => 'cobrable', 'estado_id' => Estado::idDe('cliente_facturacion', 'activo')] + $fact);
        $a = Aerolinea::firstOrCreate(['codigo_iata' => strtoupper(substr($aerolinea, 0, 2))], ['prefijo_awb' => (string) (300 + Aerolinea::count()), 'nombre' => $aerolinea, 'estado_id' => Estado::idDe('aerolinea', 'activo')]);
        $v = Vuelo::create(['aerolinea_id' => $a->id, 'numero_vuelo' => 'XX' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador')]);
        $b = Booking::create(['vuelo_id' => $v->id, 'cliente_id' => $cli->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'export')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);

        return Guia::create(['booking_id' => $b->id, 'awb_normalizado' => $this->awb(), 'tipo_carga' => $tipo, 'piezas_declaradas' => 33, 'peso_bruto_kg' => 700, 'peso_cobrable_kg' => 800, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
    }

    /** AWB valido (prefijo + serie de 7 digitos + digito de control = serie % 7) y distinto en cada llamada. */
    private function awb(): string
    {
        $serie = random_int(1000000, 9999999);

        return '134-' . $serie . ($serie % 7);
    }

    private function cliente(): Cliente
    {
        return Cliente::create(['codigo' => 'RGL' . random_int(100, 999), 'nombre' => 'Cliente reglas', 'estado_id' => Estado::idDe('cliente', 'activo')]);
    }

    public function test_grupo_suma_componentes_y_el_all_in_gana_solo_y_el_tipo_de_carga_filtra(): void
    {
        $cli = $this->cliente();
        $g = 'GRUPO X';
        $a = $this->concepto('comp_a', 'por_kg', ['regla_cantidad' => 'peso_cobrable', 'agrupa_en' => $g, 'nombre_en_cargo' => $g]);
        $b = $this->concepto('comp_b', 'por_kg', ['regla_cantidad' => 'peso_cobrable', 'agrupa_en' => $g, 'nombre_en_cargo' => $g]);
        $solo = $this->concepto('solo_bup', 'por_kg', ['regla_cantidad' => 'peso_cobrable', 'aplica_a' => 'BUP', 'nombre_en_cargo' => 'SOLO BUP']);
        foreach ([[$a, 0.1], [$b, 0.07], [$solo, 0.06]] as [$c, $t]) {
            ServicioTarifario::cambiar($cli->id, $c->id, null, $t, null, true, Carbon::parse('2026-01-01'));
        }
        $guia = $this->guia($cli, 'Prueba Air', 'LOOSE');
        $lineas = collect(ServicioCargos::lineasPara($guia));
        $this->assertCount(1, $lineas);                                          // el concepto de BUP no aplica a una guia LOOSE
        $this->assertSame(0.17, (float) $lineas[0]['tarifa']);                   // 0,10 + 0,07 sumados en una sola linea
        $this->assertSame('136.00', number_format($lineas[0]['monto'], 2, '.', '')); // 800 kg x 0,17
        $this->assertCount(2, ServicioCargos::lineasPara(tap($guia)->forceFill(['tipo_carga' => 'BUP'])));
        $this->assertSame(1, count(ServicioCargos::lineasPara(tap($guia)->forceFill(['tipo_carga' => null]))));   // tipo desconocido: no se supone nada

        $allin = $this->concepto('allin', 'por_kg', ['regla_cantidad' => 'peso_cobrable', 'agrupa_en' => $g, 'nombre_en_cargo' => $g, 'precedencia' => 10]);
        ServicioTarifario::cambiar($cli->id, $allin->id, null, 0.2, null, true, Carbon::parse('2026-01-01'));
        $this->assertSame(0.2, (float) ServicioCargos::lineasPara($guia)[0]['tarifa']);                            // all-in gana solo, no suma
    }

    public function test_pallets_por_piezas_y_por_peso_y_cliente_hibrido_av(): void
    {
        $cli = $this->cliente();
        $pp = $this->concepto('pal_pz', 'por_pallet', ['regla_cantidad' => 'pallets_piezas', 'nombre_en_cargo' => 'WOODEN PALLET']);
        $pw = $this->concepto('pal_kg', 'por_pallet', ['regla_cantidad' => 'pallets_peso', 'nombre_en_cargo' => 'BUILD UP WOODEN PALLET']);
        $bloq = $this->concepto('bloq', 'por_kg', ['regla_cantidad' => 'peso_cobrable', 'en_av' => 'bloquea', 'nombre_en_cargo' => 'COMPUESTO']);
        $solo = $this->concepto('solo', 'por_kg', ['regla_cantidad' => 'peso_cobrable', 'en_av' => 'solo', 'nombre_en_cargo' => 'LINEA AV']);
        foreach ([[$pp, 5], [$pw, 5], [$bloq, 0.2], [$solo, 0.1]] as [$c, $t]) {
            ServicioTarifario::cambiar($cli->id, $c->id, null, $t, null, true, Carbon::parse('2026-01-01'));
        }
        $guia = $this->guia($cli, 'Avianca Prueba', 'LOOSE', ['kg_por_pallet' => 400, 'hibrido_av' => true]);
        $l = collect(ServicioCargos::lineasPara($guia))->keyBy('nombre_cargo');
        $this->assertSame(['WOODEN PALLET', 'BUILD UP WOODEN PALLET', 'LINEA AV'], $l->keys()->all());   // el compuesto se bloquea con Avianca
        $this->assertSame(2.0, (float) $l['WOODEN PALLET']['cantidad']);                                  // 33 piezas / 16 = 2,06 -> 2
        $this->assertSame(2.0, (float) $l['BUILD UP WOODEN PALLET']['cantidad']);                         // 800 kg / 400
        $normal = $this->guia($this->cliente(), 'Otra Air', 'LOOSE');
        $this->assertSame([], ServicioCargos::lineasPara($normal));                                       // sin tarifas no emite nada
    }

    public function test_ajuste_de_tarifa_exoneracion_de_minimo_manual_y_recuperacion(): void
    {
        $admin = $this->crearUsuario('administrador');
        $cli = $this->cliente();
        $k = $this->concepto('kg_aj', 'por_kg', ['regla_cantidad' => 'peso_cobrable', 'nombre_en_cargo' => 'KG', 'cargo_minimo' => 150]);
        ServicioTarifario::cambiar($cli->id, $k->id, null, 0.1, null, true, Carbon::parse('2026-01-01'));
        $guia = $this->guia($cli, 'Prueba Air', 'LOOSE');
        $guia->forceFill(['estado_id' => Estado::idDe('guia', 'despachada')])->saveQuietly();
        $this->assertSame(1, ServicioAjustesCargos::recuperar($guia));
        $this->assertSame(0, ServicioAjustesCargos::recuperar($guia));                                    // ya los tenia
        $c = Cargo::where('guia_id', $guia->id)->firstOrFail();
        $this->assertSame('recuperado', $c->origen);
        $this->assertSame('150.00', $c->monto);                                                           // 80 < minimo 150

        $this->actingAs($admin)->post(route('aereo.cargos.exonerar', $c->id), ['motivo' => 'Acuerdo comercial'])->assertSessionHas('ok');
        $this->assertSame('80.00', $c->fresh()->monto);
        $this->actingAs($admin)->post(route('aereo.cargos.ajustar', $c->id), ['tarifa' => 0.12, 'motivo' => 'Tarifa pactada'])->assertSessionHas('ok');
        $c->refresh();
        $this->assertSame('96.00', $c->monto);
        $this->assertSame('0.1000', $c->tarifa_original);
        $this->actingAs($admin)->post(route('aereo.cargos.ajustar', $c->id), ['tarifa' => 0.1, 'motivo' => ''])->assertSessionHasErrors('motivo');

        $this->actingAs($admin)->post(route('aereo.cargos.manual'), ['concepto_id' => $k->id, 'cliente_id' => $cli->id, 'referencia' => 'MANUAL_1', 'cantidad' => 2, 'tarifa' => 10])->assertSessionHas('ok');
        $m = Cargo::where('referencia', 'MANUAL_1')->firstOrFail();
        $this->assertNull($m->guia_id);
        $this->assertSame('20.00', $m->monto);
        $this->actingAs($admin)->get(route('aereo.cargos.index'))->assertOk()->assertSee('MANUAL_1');

        $c->cambiarEstado('descartado', 'Prueba');
        $this->actingAs($admin)->post(route('aereo.cargos.ajustar', $c->id), ['tarifa' => 0.2, 'motivo' => 'Ya descartado'])->assertSessionHas('error');
        $this->actingAs($this->crearUsuario('gerente'))->post(route('aereo.cargos.manual'), [])->assertForbidden();
    }
}
