<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Screening;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** SCREENING del booking: registro, avance automatico a parcial y completo, validacion de piezas, certificado con versiones y error/reapertura con motivo. */
class ScreeningsTest extends TestCase
{
    /** Booking de un cliente en un vuelo abierto. */
    private function booking(string $codigo = 'PRT'): Booking
    {
        $c = Cliente::create(['codigo' => $codigo, 'nombre' => "Cliente $codigo", 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $v = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'AV' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $v->cambiarEstado('abierto');

        return Booking::create(['vuelo_id' => $v->id, 'cliente_id' => $c->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
    }

    public function test_registro_avance_certificado_y_estados(): void
    {
        Storage::fake('local');
        $admin = $this->crearUsuario('administrador');
        $b = $this->booking('SCR');
        $this->actingAs($admin)->get(route('aereo.bookings.show', $b->id))->assertOk();   // sin screening cargado tambien debe abrir
        $url = route('aereo.screenings.guardar', $b->id);

        $this->actingAs($admin)->post($url, ['piezas_total' => 10, 'piezas_verificadas' => 11])->assertSessionHasErrors('piezas_verificadas');
        $this->actingAs($admin)->post($url, ['piezas_total' => 10, 'piezas_verificadas' => 0])->assertSessionHas('ok');
        $s = Screening::firstOrFail();
        $this->assertSame('pendiente', $s->estado->codigo);
        $this->actingAs($admin)->post($url, ['piezas_total' => 10, 'piezas_verificadas' => 4]);
        $this->assertSame('parcial', $s->fresh()->estado->codigo);
        $this->actingAs($admin)->post($url, ['piezas_total' => 10, 'piezas_verificadas' => 10]);
        $this->assertSame('completo', $s->fresh()->estado->codigo);
        $this->assertSame(1, Screening::count());

        $this->actingAs($admin)->post(route('aereo.screenings.certificado', $b->id), ['archivo' => UploadedFile::fake()->create('c.pdf', 5)])->assertSessionHas('ok');
        $this->actingAs($admin)->post(route('aereo.screenings.certificado', $b->id), ['archivo' => UploadedFile::fake()->create('c2.pdf', 5)]);
        $this->assertSame(2, $s->documentos()->count());

        $this->actingAs($admin)->post(route('aereo.screenings.accion', $s->id), ['accion' => 'reabrir'])->assertSessionHas('error');
        $this->actingAs($admin)->post(route('aereo.screenings.accion', $s->id), ['accion' => 'reabrir', 'motivo' => 'Faltaba una pieza'])->assertSessionHas('ok');
        $this->assertSame('pendiente', $s->fresh()->estado->codigo);
        $this->actingAs($admin)->get(route('aereo.screenings.show', $b->id))->assertOk();
        $this->actingAs($admin)->get(route('aereo.bookings.show', $b->id))->assertOk()->assertSee('Screening');
    }
}
