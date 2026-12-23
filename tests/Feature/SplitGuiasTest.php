<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Bulto;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Recepcion;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\TipoCarga;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\PlanSplit;
use App\Modulos\Aereo\Servicios\ServicioSplitGuias;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Database\Seeders\SplitGuiasSeeder;
use Tests\TestCase;

/** REPARTO DE SPLITS (funcion `onBookingSplitChanged` de MCL): calculo del plan y reparto real de bultos entre los tramos. */
class SplitGuiasTest extends TestCase
{
    /** Booking con una guia padre (es_split) y una hija; ambas en el mismo booking (caso MAWB). */
    private function familia(int $pPadre, float $kgPadre, int $pHija, float $kgHija): array
    {
        $this->seed(SplitGuiasSeeder::class);
        $vuelo = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'SP' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $vuelo->cambiarEstado('abierto');
        $cliente = Cliente::create(['codigo' => 'SP' . random_int(1000, 9999), 'nombre' => 'Cliente split', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $booking = Booking::create(['vuelo_id' => $vuelo->id, 'cliente_id' => $cliente->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
        $padre = Guia::create(['booking_id' => $booking->id, 'awb_normalizado' => '99900000001', 'es_split' => true, 'piezas_declaradas' => $pPadre, 'peso_bruto_kg' => $kgPadre, 'peso_cobrable_kg' => $kgPadre, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
        $hija = Guia::create(['booking_id' => $booking->id, 'awb_normalizado' => '17400000002', 'split_desde_id' => $padre->id, 'piezas_declaradas' => $pHija, 'peso_bruto_kg' => $kgHija, 'peso_cobrable_kg' => $kgHija, 'estado_id' => Estado::idDe('guia', 'pendiente')]);

        return [$padre, $hija];
    }

    /** Recepcion del padre con los bultos contados (cuenta todo junto: la carga llega una sola vez). */
    private function contar(Guia $padre, int $bultos): Recepcion
    {
        $r = Recepcion::create(['guia_id' => $padre->id, 'tipo_carga_id' => TipoCarga::where('codigo', 'loose')->value('id'), 'estado_id' => Estado::idDe('recepcion', 'pendiente_fisica')]);
        for ($n = 1; $n <= $bultos; $n++) {
            Bulto::create(['recepcion_id' => $r->id, 'numero_pieza' => $n, 'estado_id' => Estado::idDe('bulto', 'recibido')]);
        }

        return $r->fresh();
    }

    /** El plan reparte en orden, con peso por bulto, y avisa sin inventar ajustes. */
    public function test_el_plan_reparte_secuencial_y_valida(): void
    {
        $tramos = [['guia_id' => 1, 'awb' => 'A', 'piezas' => 4, 'peso' => 40.0], ['guia_id' => 2, 'awb' => 'B', 'piezas' => 6, 'peso' => 60.0]];
        $p = PlanSplit::calcular($tramos, [11, 12, 13, 14, 15, 16, 17, 18, 19, 20]);
        $this->assertTrue($p['ok']);
        $this->assertSame([11, 12, 13, 14], array_column($p['tramos'][0]['bultos'], 'id'));
        $this->assertSame([1, 2, 3, 4, 5, 6], array_column($p['tramos'][1]['bultos'], 'numero'));
        $this->assertSame(10.0, $p['tramos'][1]['peso_bulto']);

        $this->assertStringContainsString('Todavía no hay piezas', PlanSplit::calcular($tramos, [])['error']);
        $this->assertStringContainsString('9 piezas contadas', PlanSplit::calcular($tramos, range(1, 9))['error']);
        $desparejo = [['guia_id' => 1, 'awb' => 'A', 'piezas' => 4, 'peso' => 40.0], ['guia_id' => 2, 'awb' => 'B', 'piezas' => 6, 'peso' => 300.0]];
        $this->assertStringContainsString('no pesan parecido', PlanSplit::calcular($desparejo, range(1, 10))['error']);
        $this->assertSame('0000000123003', PlanSplit::codigoBarras('0000000123', 3, 100));
        $this->assertSame('000000012303', PlanSplit::codigoBarras('0000000123', 3, 6));
    }

    /** Al contar todo, los bultos se reparten entre las recepciones de los tramos, renumerados y con su codigo de barras. */
    public function test_al_contar_se_reparten_los_bultos_entre_los_tramos(): void
    {
        [$padre, $hija] = $this->familia(4, 40, 6, 60);
        $this->contar($padre, 10);

        $rp = Recepcion::where('guia_id', $padre->id)->first();
        $rh = Recepcion::where('guia_id', $hija->id)->first();
        $this->assertNotNull($rh, 'se crea la recepcion del tramo hija');
        $this->assertSame(4, Bulto::where('recepcion_id', $rp->id)->count());
        $this->assertSame(6, Bulto::where('recepcion_id', $rh->id)->count());
        $this->assertSame([1, 2, 3, 4, 5, 6], Bulto::where('recepcion_id', $rh->id)->orderBy('numero_pieza')->pluck('numero_pieza')->all());
        $this->assertNotSame($rp->numero_warehouse, $rh->numero_warehouse);
        $this->assertMatchesRegularExpression('/^\d{10}$/', $rh->numero_warehouse);
        $b = Bulto::where('recepcion_id', $rh->id)->where('numero_pieza', 2)->first();
        $this->assertSame($rh->numero_warehouse . '02', $b->codigo_barras);
        $this->assertEqualsWithDelta(10.0, (float) $b->peso_kg, 0.001);
        $this->assertNotNull($rp->split_repartido_en);
        $this->assertSame($rh->id, Recepcion::where('creada_desde_split_de_id', $rp->id)->value('id'));
    }

    /** Una guia ya repartida no se vuelve a repartir, y con piezas sin contar no se reparte. */
    public function test_no_se_repite_ni_se_reparte_sin_contar(): void
    {
        [$padre, $hija] = $this->familia(4, 40, 6, 60);
        $this->contar($padre, 7);
        $this->assertNull(Recepcion::where('guia_id', $hija->id)->first(), 'faltan piezas: no se crea nada');
        $this->assertStringContainsString('7 piezas contadas', app(ServicioSplitGuias::class)->intentar($padre)['error']);

        [$p2] = $this->familia(4, 40, 6, 60);
        $this->contar($p2, 10);
        $this->assertNull(app(ServicioSplitGuias::class)->intentar($p2), 'ya repartida');
        $this->assertSame(1, \App\Nucleo\Auditoria\RegistroAuditoria::where('evento', 'split_repartido')->where('entidad_id', $p2->id)->count());
    }
}
