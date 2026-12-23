<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** VUELO COMPARTIDO AUTOMATICO (funcion `vuelosCompartidosBooking` de MCL) y emergente de pendientes de produccion. */
class VueloCompartidoTest extends TestCase
{
    /** Vuelo abierto de prueba. */
    private function vuelo(string $numero): Vuelo
    {
        $v = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => $numero, 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $v->cambiarEstado('abierto');

        return $v;
    }

    /** Booking de un cliente nuevo en el vuelo dado. */
    private function booking(Vuelo $v, string $codigo): Booking
    {
        $c = Cliente::create(['codigo' => $codigo, 'nombre' => 'Cliente ' . $codigo, 'estado_id' => Estado::idDe('cliente', 'activo')]);

        return Booking::create(['vuelo_id' => $v->id, 'cliente_id' => $c->id, 'referencia' => 'R' . $codigo, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
    }

    /** Un cliente no comparte; el segundo cliente lo marca; cancelar su booking lo desmarca. */
    public function test_la_marca_se_calcula_sola(): void
    {
        $v = $this->vuelo('VC100');
        $this->booking($v, 'VCA');
        $this->assertFalse((bool) $v->fresh()->compartido);

        $b = $this->booking($v, 'VCB');
        $this->assertTrue((bool) $v->fresh()->compartido);

        $b->cancelar('Prueba de vuelo compartido');
        $this->assertFalse((bool) $v->fresh()->compartido);
    }

    /** Mover un booking de vuelo recalcula tambien el vuelo que dejo. */
    public function test_al_mover_un_booking_se_recalcula_el_vuelo_anterior(): void
    {
        $a = $this->vuelo('VC200');
        $b = $this->vuelo('VC201');
        $this->booking($a, 'VCC');
        $movido = $this->booking($a, 'VCD');
        $this->assertTrue((bool) $a->fresh()->compartido);

        $movido->update(['vuelo_id' => $b->id]);

        $this->assertFalse((bool) $a->fresh()->compartido);
        $this->assertFalse((bool) $b->fresh()->compartido);
    }

    /** El emergente de pendientes sale al ingresar, con las fechas, y Aceptar lo oculta durante la sesion. */
    public function test_emergente_de_pendientes_y_aceptar(): void
    {
        $gerente = $this->crearUsuario('gerente');
        $this->actingAs($gerente)->get('/')->assertOk()->assertSee('Pendientes de producción')->assertSee('Última actualización de datos desde producción');

        $this->post('/pendientes/aceptar')->assertRedirect();

        $this->get('/')->assertOk()->assertDontSee('Pendientes de producción');
    }

    /** El operador no ve el emergente (es un aviso para gerencia y administracion). */
    public function test_el_operador_no_ve_el_emergente(): void
    {
        $this->actingAs($this->crearUsuario('operador'))->get('/')->assertOk()->assertDontSee('Pendientes de producción');
    }
}
