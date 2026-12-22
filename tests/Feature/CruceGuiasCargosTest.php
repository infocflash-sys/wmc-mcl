<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\ServicioCruceGuiasCargos;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** CRUCE GUIAS <-> CARGOS: cada guia despachada cae en una sola categoria segun sus cargos activos; es solo lectura. */
class CruceGuiasCargosTest extends TestCase
{
    /** Vuelo abierto con un numero dado. */
    private function vuelo(string $numero): Vuelo
    {
        return Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'CX'], ['prefijo_awb' => '555', 'nombre' => 'Cruce Air', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => $numero, 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
    }

    /** Guia despachada de un cliente en un vuelo, con los cargos (monto, estado, vuelo) que se pidan. */
    private function guia(Cliente $cli, Vuelo $v, string $awb, array $cargos): Guia
    {
        $b = Booking::create(['vuelo_id' => $v->id, 'cliente_id' => $cli->id, 'referencia' => 'R' . $awb, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
        $g = Guia::create(['booking_id' => $b->id, 'awb_normalizado' => $awb, 'piezas_declaradas' => 1, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 10, 'estado_id' => Estado::idDe('guia', 'despachada')]);
        foreach ($cargos as $i => [$monto, $estado, $vueloCargo]) {
            $con = TarifaConcepto::firstOrCreate(['codigo' => 'CRX' . $i], ['nombre' => 'Handling ' . $i, 'unidad' => 'por_kg', 'moneda' => 'USD', 'estado_id' => Estado::idDe('tarifa_concepto', 'activo')]);
            Cargo::create(['cliente_id' => $cli->id, 'guia_id' => $g->id, 'vuelo_id' => $vueloCargo->id, 'concepto_id' => $con->id, 'unidad' => 'por_kg', 'cantidad' => 1, 'tarifa' => $monto,
                'monto' => $monto, 'moneda' => 'USD', 'es_activo' => 1, 'estado_id' => Estado::idDe('cargo', $estado)]);
        }

        return $g;
    }

    /** Las cuatro categorias se asignan segun los cargos de cada guia. */
    public function test_clasifica_cada_guia_en_su_categoria(): void
    {
        $cli = Cliente::create(['codigo' => 'CR' . random_int(100, 999), 'nombre' => 'Cliente cruce', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $v1 = $this->vuelo('CX' . random_int(100, 499));
        $v2 = $this->vuelo('CX' . random_int(500, 999));
        $sin = $this->guia($cli, $v1, '55500000001', []);
        $otro = $this->guia($cli, $v1, '55500000002', [[10, 'pendiente', $v2]]);
        $pend = $this->guia($cli, $v1, '55500000003', [[10, 'facturado', $v1], [5, 'pendiente', $v1]]);
        $ok = $this->guia($cli, $v1, '55500000004', [[10, 'facturado', $v1]]);

        $guias = app(ServicioCruceGuiasCargos::class)->guias($cli->id)->keyBy('id');

        $this->assertSame('sin_cargo', $guias[$sin->id]->categoria);
        $this->assertSame('vuelo_distinto', $guias[$otro->id]->categoria);
        $this->assertSame('cargo_sin_factura', $guias[$pend->id]->categoria);
        $this->assertSame('facturada', $guias[$ok->id]->categoria);
        $this->assertEqualsWithDelta(15.0, $guias[$pend->id]->monto, 0.001);
    }

    /** La pantalla abre para quien puede ver liquidaciones y un cliente de prueba no entra en el cruce. */
    public function test_pantalla_y_clientes_de_prueba(): void
    {
        $prueba = Cliente::create(['codigo' => 'CP' . random_int(100, 999), 'nombre' => 'Cliente de prueba', 'es_prueba' => true, 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $g = $this->guia($prueba, $this->vuelo('CX' . random_int(100, 999)), '55500000009', []);

        $this->assertFalse(app(ServicioCruceGuiasCargos::class)->guias()->contains('id', $g->id));
        $this->actingAs($this->crearUsuario('operador'))->get(route('aereo.liquidaciones.cruce'))->assertOk()->assertSee('Cruce de guías y cargos');
    }
}
