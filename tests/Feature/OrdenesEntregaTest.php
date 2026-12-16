<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\EntregaSeguimiento;
use App\Modulos\Aereo\Modelos\OrdenEntrega;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** ORDEN DE ENTREGA (DO): alta con numeracion, guias por AWB, despacho solo con guias, hitos del camion en orden, pantallas y permisos. */
class OrdenesEntregaTest extends TestCase
{
    /** Vuelo abierto con una guia de $kg kilos. */
    private function escenario(float $kg = 1000, ?Vuelo $vuelo = null): array
    {
        $vuelo ??= $this->vuelo();
        $c = Cliente::firstOrCreate(['codigo' => 'ULDC'], ['nombre' => 'Cliente uld', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $b = Booking::create(['vuelo_id' => $vuelo->id, 'cliente_id' => $c->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
        $g = Guia::create(['booking_id' => $b->id, 'awb_normalizado' => $this->awb(), 'piezas_declaradas' => 4, 'peso_bruto_kg' => $kg, 'peso_cobrable_kg' => $kg, 'estado_id' => Estado::idDe('guia', 'pendiente')]);

        return [null, $g, $vuelo];
    }

    /** AWB valido al azar: prefijo 134, serie de 7 digitos y digito verificador (serie mod 7). */
    private function awb(): string
    {
        $serie = random_int(1000000, 9999999);

        return "134-{$serie}" . ($serie % 7);
    }

    /** Vuelo abierto de prueba. */
    private function vuelo(): Vuelo
    {
        $v = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'AV' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $v->cambiarEstado('abierto');

        return $v;
    }

    public function test_orden_agrega_guia_despacha_y_sigue_el_camion_en_orden(): void
    {
        $admin = $this->crearUsuario('administrador');
        [, $g] = $this->escenario();
        $this->actingAs($admin)->post(route('aereo.ordenes_entrega.store'), ['metodo_custodia' => 'sello', 'sello_numero' => '123', 'empresa' => 'CO Transportation'])->assertSessionHas('ok');
        $o = OrdenEntrega::latest('id')->firstOrFail();
        $this->assertStringStartsWith('DO-', $o->numero);

        $this->actingAs($admin)->post(route('aereo.ordenes_entrega.despachar', $o->id))->assertSessionHas('error');                  // sin guias
        $this->actingAs($admin)->post(route('aereo.ordenes_entrega.guia', $o->id), ['awb' => '999'])->assertSessionHas('error');       // no existe
        $this->actingAs($admin)->post(route('aereo.ordenes_entrega.guia', $o->id), ['awb' => $g->awb_normalizado])->assertSessionHas('ok');
        $this->actingAs($admin)->post(route('aereo.ordenes_entrega.guia', $o->id), ['awb' => $g->awb_normalizado])->assertSessionHas('error');   // repetida
        $this->actingAs($admin)->post(route('aereo.ordenes_entrega.uld', $o->id), ['uld_numero' => 'pmc1'])->assertSessionHas('ok');
        $this->actingAs($admin)->post(route('aereo.ordenes_entrega.despachar', $o->id))->assertSessionHas('ok');
        $this->assertTrue($o->fresh()->estaEn('despachada'));
        $this->actingAs($admin)->post(route('aereo.ordenes_entrega.guia', $o->id), ['awb' => $g->awb_normalizado])->assertSessionHas('error');   // ya despachada

        $seg = $o->fresh()->seguimiento;
        $this->actingAs($admin)->post(route('aereo.ordenes_entrega.hito', [$o->id, 'camion_cargado_en']))->assertSessionHas('error');    // falta el anterior
        foreach (array_keys(EntregaSeguimiento::HITOS) as $hito) {
            $this->actingAs($admin)->post(route('aereo.ordenes_entrega.hito', [$o->id, $hito]))->assertSessionHas('ok');
        }
        $this->assertTrue($seg->fresh()->estaEn('completado'));
        $this->actingAs($admin)->post(route('aereo.ordenes_entrega.hito', [$o->id, 'llegada_mcl_en']))->assertSessionHas('error');         // ya marcado
        $this->actingAs($admin)->get(route('aereo.ordenes_entrega.show', $o->id))->assertOk()->assertSee($o->numero)->assertSee('Fin de descarga');
        $this->actingAs($this->crearUsuario('gerente'))->post(route('aereo.ordenes_entrega.despachar', $o->id))->assertForbidden();
    }
}
