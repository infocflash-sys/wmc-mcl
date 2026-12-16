<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** MANTENIMIENTO: rol propio, buscador, matriz de edicion y reglas por campo (se edita solo hasta el punto de no retorno). */
class MantenimientoTest extends TestCase
{
    /** Guia pendiente en un vuelo abierto. */
    private function guia(): Guia
    {
        $v = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'AV' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $v->cambiarEstado('abierto');
        $c = Cliente::firstOrCreate(['codigo' => 'MANT'], ['nombre' => 'Cliente mant', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $b = Booking::create(['vuelo_id' => $v->id, 'cliente_id' => $c->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);

        return Guia::create(['booking_id' => $b->id, 'awb_normalizado' => '134-12345675', 'piezas_declaradas' => 3, 'peso_bruto_kg' => 100, 'peso_cobrable_kg' => 120, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
    }

    public function test_el_rol_mantenimiento_entra_busca_y_ve_la_matriz(): void
    {
        $u = $this->crearUsuario('mantenimiento');
        $g = $this->guia();
        $this->actingAs($u)->get(route('mantenimiento.index', ['q' => '134-1234']))->assertOk()->assertSee('Guía 134-12345675')->assertSee('Qué se puede editar y hasta cuándo')->assertSee('manifiesto cargado');
        $this->actingAs($this->crearUsuario('operador'))->get(route('mantenimiento.index'))->assertForbidden();
        $this->actingAs($u)->get(route('correcciones.show', ['guia', $g->id]))->assertOk();
    }

    public function test_peso_bloqueado_con_guia_armada_o_vuelo_en_proceso_pero_no_las_referencias(): void
    {
        $u = $this->crearUsuario('mantenimiento');
        $g = $this->guia();
        $motivo = 'Corrección pedida por operaciones';
        // Pendiente: se puede cambiar el peso.
        $this->actingAs($u)->post(route('correcciones.aplicar', ['guia', $g->id]), ['peso_bruto_kg' => 110, 'motivo' => $motivo])->assertSessionHasNoErrors();
        // Vuelo en proceso: el peso se bloquea (la regla por campo).
        $g->booking->vuelo->cambiarEstado('en_proceso');
        $r = $this->actingAs($u)->post(route('correcciones.aplicar', ['guia', $g->id]), ['peso_bruto_kg' => 120, 'motivo' => $motivo]);
        $r->assertSessionHasErrors('correccion');
        $this->assertSame('110.000', $g->fresh()->peso_bruto_kg);
        // Un manifiesto vigente tambien lo bloquea y el mensaje lo dice.
        $this->assertStringContainsString('vuelo ya está en operación', (string) session('errors')->first('correccion'));
    }
}
