<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\ServicioTableroBodega;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pruebas del TABLERO DE BODEGA AEREO: el estado de una guia avanza con la recepcion, el ULD y la orden de entrega,
 * y solo queda "entregada" cuando el chofer cerro la descarga.
 */
class TableroBodegaTest extends TestCase
{
    /** Crea vuelo, booking y guia sin recepcion; devuelve [guia, vuelo]. */
    private function guia(string $awb): array
    {
        $vuelo = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'AV' . random_int(100, 999),
            'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'),
            'salida_programada' => now()->addDay(),
            'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $vuelo->cambiarEstado('abierto');
        $cliente = Cliente::firstOrCreate(['codigo' => 'EXPRESS'], ['nombre' => 'Express Line', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $booking = Booking::create(['vuelo_id' => $vuelo->id, 'cliente_id' => $cliente->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);

        return [Guia::create(['booking_id' => $booking->id, 'awb_normalizado' => $awb, 'piezas_declaradas' => 3, 'peso_bruto_kg' => 100, 'peso_cobrable_kg' => 120, 'estado_id' => Estado::idDe('guia', 'pendiente')]), $vuelo];
    }

    /** Estado que muestra el tablero para la guia. */
    private function estadoDe(Guia $g): string
    {
        return app(ServicioTableroBodega::class)->consultar(['buscar' => $g->awb_normalizado])['filas']->first()->estado;
    }

    /** Una guia recien creada figura en "booking" y sigue en bodega. */
    public function test_una_guia_nueva_esta_en_booking(): void
    {
        [$g] = $this->guia('134-11111111');
        $r = app(ServicioTableroBodega::class)->consultar(['buscar' => '11111111']);

        $this->assertSame('booking', $r['filas']->first()->estado);
        $this->assertTrue($r['filas']->first()->en_bodega);
    }

    /** Recepcion, ULD, orden de entrega y cierre de descarga la llevan hasta "entregada"; la orden en borrador no cuenta. */
    public function test_el_estado_avanza_hasta_entregada(): void
    {
        [$g, $vuelo] = $this->guia('134-22222222');
        $ahora = now()->toDateTimeString();
        DB::table('aereo_recepciones')->insert(['guia_id' => $g->id, 'tipo_carga_id' => \App\Modulos\Aereo\Modelos\TipoCarga::where('codigo', 'loose')->value('id'), 'estado_id' => Estado::idDe('recepcion', 'en_fisica'), 'created_at' => $ahora, 'updated_at' => $ahora]);
        $this->assertSame('documental', $this->estadoDe($g));
        DB::table('aereo_recepciones')->where('guia_id', $g->id)->update(['estado_id' => Estado::idDe('recepcion', 'completa')]);
        $this->assertSame('recibida', $this->estadoDe($g));

        $uldId = DB::table('aereo_ulds')->insertGetId(['vuelo_id' => $vuelo->id, 'uld_tipo_id' => DB::table('aereo_uld_tipos')->value('id'), 'numero' => 'PMC99999', 'estado_id' => Estado::idDe('uld', 'abierta'), 'created_at' => $ahora, 'updated_at' => $ahora]);
        DB::table('aereo_uld_guias')->insert(['uld_id' => $uldId, 'guia_id' => $g->id, 'estado_id' => Estado::idDe('uld_guia', 'activa'), 'created_at' => $ahora, 'updated_at' => $ahora]);
        $this->assertSame('built', $this->estadoDe($g));

        $ordenId = DB::table('aereo_ordenes_entrega')->insertGetId(['numero' => 'DO-T' . random_int(1000, 9999), 'metodo_custodia' => 'sello', 'fecha' => $ahora, 'estado_id' => Estado::idDe('orden_entrega', 'borrador'), 'created_at' => $ahora, 'updated_at' => $ahora]);
        DB::table('aereo_orden_entrega_ulds')->insert(['orden_entrega_id' => $ordenId, 'uld_numero' => 'PMC99999', 'uld_id' => $uldId, 'estado_id' => Estado::idDe('orden_entrega_uld', 'activa'), 'created_at' => $ahora, 'updated_at' => $ahora]);
        $this->assertSame('built', $this->estadoDe($g), 'una orden en borrador no es despacho');

        DB::table('aereo_ordenes_entrega')->where('id', $ordenId)->update(['estado_id' => Estado::idDe('orden_entrega', 'despachada')]);
        $this->assertSame('despachada', $this->estadoDe($g));

        DB::table('aereo_entregas_seguimiento')->insert(['orden_entrega_id' => $ordenId, 'descarga_fin_en' => $ahora, 'estado_id' => Estado::idDe('entrega_seguimiento', 'pendiente'), 'created_at' => $ahora, 'updated_at' => $ahora]);
        $this->assertSame('entregada', $this->estadoDe($g));
    }

    /** La pantalla carga para un administrador y exige sesion. */
    public function test_la_pantalla_carga_y_esta_protegida(): void
    {
        $this->actingAs($this->crearUsuario('administrador'))->get(route('aereo.tablero.index'))->assertOk()->assertSee('Tablero de bodega');
        auth()->logout();
        $this->get(route('aereo.tablero.index'))->assertRedirect();
    }
}
