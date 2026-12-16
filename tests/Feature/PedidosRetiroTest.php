<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\PedidoRetiro;
use App\Modulos\Aereo\Modelos\Retiro;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** PEDIDOS DE RETIRO del cliente: alta desde el booking, edicion solo solicitado, documentos con version, proceso con orden PU y cancelacion con motivo. */
class PedidosRetiroTest extends TestCase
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

    public function test_circuito_alta_documento_proceso_y_cancelacion(): void
    {
        Storage::fake('local');
        $admin = $this->crearUsuario('administrador');
        $b = $this->booking();

        $this->actingAs($admin)->post(route('aereo.pedidos_retiro.store'), ['booking_id' => $b->id, 'ubicacion_retiro' => 'WFS', 'listo_desde' => '2026-12-10', 'ultimo_dia_libre' => '2026-12-05'])->assertSessionHasErrors('ultimo_dia_libre');
        $this->actingAs($admin)->post(route('aereo.pedidos_retiro.store'), ['booking_id' => $b->id, 'ubicacion_retiro' => 'WFS', 'listo_desde' => '2026-12-10', 'ultimo_dia_libre' => '2026-12-14'])->assertRedirect();
        $p = PedidoRetiro::firstOrFail();
        $this->assertSame('solicitado', $p->estado->codigo);

        $this->actingAs($admin)->post(route('aereo.pedidos_retiro.documento', $p->id), ['archivo' => UploadedFile::fake()->create('awb.pdf', 10)])->assertSessionHas('ok');
        $this->actingAs($admin)->post(route('aereo.pedidos_retiro.documento', $p->id), ['archivo' => UploadedFile::fake()->create('awb2.pdf', 10)]);
        $this->assertSame(2, $p->documentos()->count());

        $orden = Retiro::create(['ubicacion_retiro' => 'WFS', 'estado_id' => Estado::idDe('retiro', 'borrador')]);
        $this->actingAs($admin)->post(route('aereo.pedidos_retiro.procesar', $p->id), ['retiro_id' => $orden->id])->assertSessionHas('ok');
        $p->refresh();
        $this->assertSame('procesado', $p->estado->codigo);
        $this->assertSame($orden->id, $p->retiro_id);

        // Procesado: no se edita ni se suben documentos; reabrir y cancelar exigen motivo.
        $this->actingAs($admin)->put(route('aereo.pedidos_retiro.update', $p->id), ['notas' => 'x'])->assertSessionHas('error');
        $this->actingAs($admin)->post(route('aereo.pedidos_retiro.accion', $p->id), ['accion' => 'cancelar'])->assertSessionHas('error');
        $this->actingAs($admin)->post(route('aereo.pedidos_retiro.accion', $p->id), ['accion' => 'cancelar', 'motivo' => 'El cliente desistio'])->assertSessionHas('ok');
        $this->assertSame('cancelado', $p->fresh()->estado->codigo);
        $this->actingAs($admin)->get(route('aereo.pedidos_retiro.index'))->assertOk()->assertSee('Cliente PRT');
        $this->actingAs($admin)->get(route('aereo.pedidos_retiro.show', $p->id))->assertOk();
    }
}
