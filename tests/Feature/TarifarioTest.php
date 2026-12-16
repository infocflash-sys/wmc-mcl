<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\ClienteFacturacion;
use App\Modulos\Aereo\Modelos\TarifaCliente;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use App\Modulos\Aereo\Servicios\ServicioTarifario;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** TARIFARIO: versiones con vigencia (la anterior se cierra y queda de historial), una sola vigente garantizada por la base, busqueda por fecha y aerolinea, pantallas y permisos. */
class TarifarioTest extends TestCase
{
    /** Cliente y concepto de prueba. */
    private function base(): array
    {
        $c = Cliente::create(['codigo' => 'TAR', 'nombre' => 'Cliente TAR', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $k = TarifaConcepto::create(['codigo' => 'handling_test', 'nombre' => 'Handling test', 'unidad' => 'por_kg', 'tarifa_lista' => 0.04, 'moneda' => 'USD', 'estado_id' => Estado::idDe('tarifa_concepto', 'activo')]);

        return [$c, $k];
    }

    public function test_cambiar_un_precio_crea_version_y_conserva_el_historial(): void
    {
        $this->crearUsuario('administrador');
        [$c, $k] = $this->base();
        $a = ServicioTarifario::cambiar($c->id, $k->id, null, 0.04, null, true, Carbon::parse('2026-01-01'));
        $this->assertSame(ServicioTarifario::cambiar($c->id, $k->id, null, 0.04, null, true, Carbon::parse('2026-03-01'))->id, $a->id);   // igual: no duplica
        $b = ServicioTarifario::cambiar($c->id, $k->id, null, 0.06, null, true, Carbon::parse('2026-10-15'));

        $a->refresh();
        $this->assertSame('reemplazada', $a->estado->codigo);
        $this->assertSame('2026-10-14', $a->vigente_hasta->toDateString());
        $this->assertNull($a->es_vigente);
        $this->assertSame(1, TarifaCliente::where('es_vigente', 1)->count());
        // Por fecha: antes del escalon rige 0,04; despues 0,06.
        $this->assertSame($a->id, ServicioTarifario::vigente($c->id, $k->id, null, Carbon::parse('2026-09-01'))->id);
        $this->assertSame($b->id, ServicioTarifario::vigente($c->id, $k->id, null, Carbon::parse('2026-11-01'))->id);
        $this->assertNull(ServicioTarifario::vigente($c->id, $k->id, null, Carbon::parse('2025-12-31')));
    }

    public function test_la_base_impide_dos_vigentes_y_la_tarifa_de_aerolinea_gana(): void
    {
        $this->crearUsuario('administrador');
        [$c, $k] = $this->base();
        $av = Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')]);
        $general = ServicioTarifario::cambiar($c->id, $k->id, null, 0.10, null, true, Carbon::parse('2026-01-01'));
        $propia = ServicioTarifario::cambiar($c->id, $k->id, $av->id, 0.12, null, true, Carbon::parse('2026-01-01'));
        $this->assertSame($propia->id, ServicioTarifario::vigente($c->id, $k->id, $av->id, Carbon::parse('2026-05-01'))->id);
        $this->assertSame($general->id, ServicioTarifario::vigente($c->id, $k->id, 9999, Carbon::parse('2026-05-01'))->id);

        // Saltando el servicio, la base rechaza una segunda vigente para el mismo cliente + concepto (sin aerolinea).
        $error = $this->intentarSql(fn () => DB::table('tarifas_cliente')->insert([
            'cliente_id' => $c->id, 'concepto_id' => $k->id, 'tarifa' => 0.5, 'vigente_desde' => '2026-02-01', 'es_vigente' => 1,
            'estado_id' => Estado::idDe('tarifa_cliente', 'vigente'), 'created_at' => now(), 'updated_at' => now(),
        ]));
        $this->assertStringContainsString('Duplicate', (string) $error);
        // Una vigencia que no empieza despues de la actual se rechaza.
        $this->expectException(\App\Nucleo\Excepciones\OperacionNoPermitida::class);
        ServicioTarifario::cambiar($c->id, $k->id, null, 0.2, null, true, Carbon::parse('2026-01-01'));
    }

    public function test_pantallas_y_permisos(): void
    {
        $admin = $this->crearUsuario('administrador');
        [$c, $k] = $this->base();
        $this->actingAs($admin)->post(route('aereo.tarifario.cambiar', $c->id), ['concepto_id' => $k->id, 'tarifa' => '0.05', 'vigente_desde' => '2026-02-01', 'habilitada' => 1])->assertSessionHas('ok');
        $this->actingAs($admin)->post(route('aereo.tarifario.facturacion', $c->id), ['razon_social' => 'TAR LLC', 'base_peso' => 'bruto', 'condicion_pago_dias' => 15, 'cargos_automaticos' => 1])->assertSessionHas('ok');
        $this->assertSame('bruto', ClienteFacturacion::where('cliente_id', $c->id)->first()->base_peso);
        $this->actingAs($admin)->get(route('aereo.tarifario.index'))->assertOk()->assertSee('Cliente TAR');
        $this->actingAs($admin)->get(route('aereo.tarifario.cliente', $c->id))->assertOk()->assertSee('Handling test');
        $this->actingAs($admin)->post(route('aereo.tarifario.concepto'), ['nombre' => 'Concepto Nuevo', 'unidad' => 'plano', 'tarifa_lista' => 10])->assertSessionHas('ok');
        $this->actingAs($admin)->post(route('aereo.tarifario.concepto'), ['nombre' => 'Concepto Nuevo', 'unidad' => 'plano'])->assertSessionHas('error');
    }
}
