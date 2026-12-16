<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\ClienteFacturacion;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\ServicioTarifario;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** CARGOS (liquidacion previa): nacen al despachar, calculo con minimo, no duplican, se descartan al deshacer el despacho, pantalla y permisos. */
class CargosTest extends TestCase
{
    /** Cliente con cargos automaticos, dos tarifas (por kg con minimo y por AWB) y una guia de export lista para despachar. */
    private function escenario(bool $automatico = true): Guia
    {
        $cli = Cliente::create(['codigo' => 'CGO' . random_int(100, 999), 'nombre' => 'Cliente cargos', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        ClienteFacturacion::create(['cliente_id' => $cli->id, 'cargos_automaticos' => $automatico, 'base_peso' => 'cobrable', 'estado_id' => Estado::idDe('cliente_facturacion', 'activo')]);
        $activo = Estado::idDe('tarifa_concepto', 'activo');
        $kg = TarifaConcepto::create(['codigo' => 'kg_t' . random_int(1, 9999), 'nombre' => 'Por kilo', 'unidad' => 'por_kg', 'moneda' => 'USD', 'estado_id' => $activo]);
        $awb = TarifaConcepto::create(['codigo' => 'awb_t' . random_int(1, 9999), 'nombre' => 'Por guia', 'unidad' => 'por_awb', 'moneda' => 'USD', 'estado_id' => $activo]);
        $pal = TarifaConcepto::create(['codigo' => 'pal_t' . random_int(1, 9999), 'nombre' => 'Por pallet', 'unidad' => 'por_pallet', 'moneda' => 'USD', 'estado_id' => $activo]);
        ServicioTarifario::cambiar($cli->id, $kg->id, null, 0.10, 20.0, true, Carbon::parse('2026-01-01'));
        ServicioTarifario::cambiar($cli->id, $awb->id, null, 50, null, true, Carbon::parse('2026-01-01'));
        ServicioTarifario::cambiar($cli->id, $pal->id, null, 5, null, true, Carbon::parse('2026-01-01'));

        $vuelo = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'AV' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $vuelo->cambiarEstado('abierto');
        $b = Booking::create(['vuelo_id' => $vuelo->id, 'cliente_id' => $cli->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'export')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);

        return Guia::create(['booking_id' => $b->id, 'awb_normalizado' => '134-12345675', 'piezas_declaradas' => 1, 'peso_bruto_kg' => 100, 'peso_cobrable_kg' => 120, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
    }

    public function test_al_despachar_nacen_los_cargos_automaticos_con_minimo_y_sin_duplicar(): void
    {
        $this->crearUsuario('administrador');
        $guia = $this->escenario();
        $guia->despachar();

        $cargos = Cargo::where('guia_id', $guia->id)->get();
        $this->assertCount(2, $cargos);                                          // el pallet no se calcula solo
        $kg = $cargos->firstWhere('unidad', 'por_kg');
        $this->assertSame('20.00', $kg->monto);                                  // 120 kg x 0,10 = 12 < minimo 20
        $this->assertNotNull($kg->minimo_aplicado);
        $this->assertSame('50.00', $cargos->firstWhere('unidad', 'por_awb')->monto);
        $this->assertTrue($kg->estaEn('pendiente'));

        $this->assertSame([], \App\Modulos\Aereo\Servicios\ServicioCargos::generarPara($guia->fresh()));   // idempotente
        $error = $this->intentarSql(fn () => DB::table('aereo_cargos')->insert(array_merge($kg->only(['cliente_id', 'booking_id', 'guia_id', 'vuelo_id', 'concepto_id', 'unidad', 'cantidad', 'tarifa', 'monto']), ['es_activo' => 1, 'despachado_en' => now(), 'estado_id' => $kg->estado_id, 'created_at' => now(), 'updated_at' => now()])));
        $this->assertStringContainsString('Duplicate', (string) $error);
    }

    public function test_cliente_sin_cargos_automaticos_no_genera_nada(): void
    {
        $this->crearUsuario('administrador');
        $guia = $this->escenario(false);
        $guia->despachar();
        $this->assertSame(0, Cargo::where('guia_id', $guia->id)->count());
    }

    public function test_deshacer_el_despacho_descarta_los_pendientes_y_redespachar_regenera(): void
    {
        $this->crearUsuario('administrador');
        $guia = $this->escenario();
        $guia->despachar();
        $guia->fresh()->deshacerDespacho('Despacho por error');
        $this->assertSame(2, Cargo::where('guia_id', $guia->id)->whereHas('estado', fn ($e) => $e->where('codigo', 'descartado'))->count());
        $this->assertDatabaseHas('aereo_cargos', ['guia_id' => $guia->id, 'es_activo' => null]);

        $guia->fresh()->despachar();
        $this->assertSame(2, Cargo::where(['guia_id' => $guia->id, 'es_activo' => 1])->count());
        $this->assertSame(4, Cargo::where('guia_id', $guia->id)->count());        // los descartados quedan de historial
    }

    public function test_pantalla_y_descarte_manual_exigen_motivo(): void
    {
        $admin = $this->crearUsuario('administrador');
        $guia = $this->escenario();
        $guia->despachar();
        $cargo = Cargo::where('guia_id', $guia->id)->first();

        $this->actingAs($admin)->get(route('aereo.cargos.index'))->assertOk()->assertSee('Cargos pendientes');
        $this->actingAs($admin)->post(route('aereo.cargos.descartar', $cargo->id), ['motivo' => ''])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('aereo.cargos.descartar', $cargo->id), ['motivo' => 'Cargo cargado por error'])->assertSessionHas('ok');
        $this->assertTrue($cargo->fresh()->estaEn('descartado'));
    }
}
