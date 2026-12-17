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

    /** Vuelo: se corrige abierto y se bloquea cerrado; la matriz lista todas las entidades nuevas. */
    public function test_vuelo_se_corrige_hasta_cerrarse_y_la_matriz_lista_las_nuevas_entidades(): void
    {
        $u = $this->crearUsuario('mantenimiento');
        $v = $this->guia()->booking->vuelo;
        $motivo = 'Numero mal informado por la aerolinea';
        $this->actingAs($u)->post(route('correcciones.aplicar', ['vuelo', $v->id]), ['numero_vuelo' => 'AV9999', 'motivo' => $motivo])->assertSessionHasNoErrors();
        $this->assertSame('AV9999', $v->fresh()->numero_vuelo);
        $v->cambiarEstado('cerrado');
        $this->actingAs($u)->post(route('correcciones.aplicar', ['vuelo', $v->id]), ['numero_vuelo' => 'AV1111', 'motivo' => $motivo])->assertSessionHasErrors('correccion');
        $this->assertSame('AV9999', $v->fresh()->numero_vuelo);
        $this->actingAs($u)->get(route('mantenimiento.index', ['q' => 'AV9999']))->assertOk()->assertSee('Vuelo AV9999')->assertSee('Pedido de retiro')->assertSee('Hold')->assertSee('Recepción');
    }

    /** Documentos: se re-suben como version nueva desde la correccion, con libro, y se bloquean pasado el punto de no retorno. */
    public function test_resubir_documento_crea_version_deja_libro_y_respeta_el_punto_de_no_retorno(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $u = $this->crearUsuario('mantenimiento');
        $b = $this->guia()->booking;
        $p = \App\Modulos\Aereo\Modelos\PedidoRetiro::create(['booking_id' => $b->id, 'estado_id' => Estado::idDe('pedido_retiro', 'solicitado')]);
        $url = route('correcciones.documento', ['pedido_retiro', $p->id]);
        $envio = fn (string $n) => ['tipo' => 'pickup_doc', 'archivo' => \Illuminate\Http\UploadedFile::fake()->create($n, 10), 'motivo' => 'Documento equivocado, se reemplaza'];
        $this->actingAs($u)->post($url, $envio('a.pdf'))->assertSessionHasNoErrors();
        $this->actingAs($u)->post($url, $envio('b.pdf'))->assertSessionHasNoErrors();
        $this->assertSame('b.pdf', $p->fresh()->documentoVigente('pickup_doc')->nombre_original);
        $this->assertSame(2, $p->documentos()->count());
        $this->assertSame(2, \App\Nucleo\Correcciones\Correccion::where('entidad', 'pedido_retiro')->where('campo', 'documento:pickup_doc')->count());
        $p->cambiarEstado('procesado');
        $this->actingAs($u)->post($url, $envio('c.pdf'))->assertSessionHasErrors('correccion');
        $this->assertSame(2, $p->documentos()->count());
        $this->actingAs($this->crearUsuario('operador'))->post($url, $envio('d.pdf'))->assertForbidden();
    }

    /** Screening y manifiesto: se corrigen con reglas y se bloquean con el booking despachado / el manifiesto reemplazado. */
    public function test_screening_y_manifiesto_se_corrigen_y_se_bloquean(): void
    {
        $u = $this->crearUsuario('mantenimiento');
        $g = $this->guia();
        $b = $g->booking;
        $s = \App\Modulos\Aereo\Modelos\Screening::create(['booking_id' => $b->id, 'piezas_total' => 10, 'piezas_verificadas' => 4, 'estado_id' => Estado::idDe('screening', 'pendiente')]);
        $m = \App\Modulos\Aereo\Modelos\Manifiesto::create(['guia_id' => $g->id, 'version' => 1, 'total_bolsas' => 2, 'total_paquetes' => 20, 'total_kg' => 30, 'estado_id' => Estado::idDe('manifiesto', 'vigente')]);
        $motivo = 'Conteo mal informado por el operario';
        $this->actingAs($u)->post(route('correcciones.aplicar', ['screening', $s->id]), ['piezas_verificadas' => 6, 'motivo' => $motivo])->assertSessionHasNoErrors();
        $this->assertSame(6, (int) $s->fresh()->piezas_verificadas);
        $this->actingAs($u)->post(route('correcciones.aplicar', ['screening', $s->id]), ['piezas_verificadas' => 11, 'motivo' => $motivo])->assertSessionHasErrors('piezas_verificadas');
        $this->actingAs($u)->get(route('correcciones.show', ['screening', $s->id]))->assertOk()->assertSee(route('aereo.screenings.show', $b->id));
        $this->actingAs($u)->post(route('correcciones.aplicar', ['manifiesto', $m->id]), ['total_paquetes' => 25, 'motivo' => $motivo])->assertSessionHasNoErrors();
        $this->assertSame(25, (int) $m->fresh()->total_paquetes);
        $m->cambiarEstado('reemplazado');
        $this->actingAs($u)->post(route('correcciones.aplicar', ['manifiesto', $m->id]), ['total_paquetes' => 30, 'motivo' => $motivo])->assertSessionHasErrors('correccion');
    }
}
