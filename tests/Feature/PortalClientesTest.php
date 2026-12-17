<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** PORTAL DE CLIENTES: el cliente crea sus bookings y carga sus guias (individual y masiva) sin salirse de lo propio. */
class PortalClientesTest extends TestCase
{
    private Cliente $a;
    private Cliente $b;
    private Vuelo $vuelo;
    private Usuario $uA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = Cliente::create(['codigo' => 'PCA', 'nombre' => 'Portal Alfa', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $this->b = Cliente::create(['codigo' => 'PCB', 'nombre' => 'Portal Beta', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $this->vuelo = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'AV' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $this->vuelo->cambiarEstado('abierto');
        $this->uA = $this->externo($this->a);
    }

    /** Usuario externo del cliente con el rol 'cliente'. */
    private function externo(Cliente $c): Usuario
    {
        $u = Usuario::create(['nombre' => 'Ext ' . $c->codigo, 'email' => strtolower($c->codigo) . '@cliente.test', 'clave' => 'clave-de-prueba-1', 'cliente_id' => $c->id, 'estado_id' => Estado::idDe('usuario', 'activo')]);
        $u->asignarRol(Rol::where('codigo', 'cliente')->firstOrFail());

        return $u;
    }

    /** Datos de un booking nuevo. */
    private function datosBooking(array $extra = []): array
    {
        return $extra + ['vuelo_id' => $this->vuelo->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'referencia' => 'MI-REF'];
    }

    /** Un AWB valido con el prefijo 134 (digito verificador = serial % 7). */
    private function awb(int $serial): string
    {
        return '134' . str_pad((string) $serial, 7, '0', STR_PAD_LEFT) . ($serial % 7);
    }

    public function test_el_cliente_crea_su_booking_y_el_cliente_lo_fija_el_sistema(): void
    {
        $this->actingAs($this->uA)->get(route('portal.index'))->assertOk()->assertSee('Mi carga');
        $r = $this->actingAs($this->uA)->post(route('portal.bookings.store'), $this->datosBooking(['cliente_id' => $this->b->id]));
        $booking = Booking::withoutGlobalScopes()->latest('id')->first();
        $r->assertRedirect(route('portal.booking', $booking->id));
        $this->assertSame($this->a->id, (int) $booking->cliente_id);
    }

    public function test_guia_individual_y_masiva_todo_o_nada(): void
    {
        $this->actingAs($this->uA)->post(route('portal.bookings.store'), $this->datosBooking());
        $b = Booking::withoutGlobalScopes()->latest('id')->first();
        $this->actingAs($this->uA)->post(route('portal.guias.store', $b->id), ['awb_normalizado' => $this->awb(1234567), 'piezas_declaradas' => 2, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 12])->assertSessionHasNoErrors();
        $this->assertSame(1, Guia::where('booking_id', $b->id)->count());

        // Lote con una linea mala (AWB invalido): no se carga ninguna.
        $malo = $this->awb(2000001) . ";3;50;60\n13400000009;1;5;5\n";
        $this->actingAs($this->uA)->post(route('portal.guias.masivo', $b->id), ['lineas' => $malo])->assertSessionHas('errores_masivo');
        $this->assertSame(1, Guia::where('booking_id', $b->id)->count());

        // Lote correcto con coma decimal y tabulacion.
        $bueno = $this->awb(2000001) . ";3;50,5;60,25\n" . $this->awb(2000002) . "\t1\t5\t6\tsi\tno";
        $this->actingAs($this->uA)->post(route('portal.guias.masivo', $b->id), ['lineas' => $bueno])->assertSessionHas('ok');
        $this->assertSame(3, Guia::where('booking_id', $b->id)->count());
        $this->assertTrue((bool) Guia::where('awb_normalizado', $this->awb(2000002))->first()->tiene_mercancia_peligrosa);

        // Repetida dentro del lote y ya cargada: error y nada nuevo.
        $this->actingAs($this->uA)->post(route('portal.guias.masivo', $b->id), ['lineas' => $this->awb(2000001) . ";1;5;5"])->assertSessionHas('errores_masivo');
        $this->assertSame(3, Guia::where('booking_id', $b->id)->count());
    }

    public function test_no_se_carga_en_booking_ajeno_ni_en_vuelo_cerrado_ni_se_entra_a_lo_interno(): void
    {
        $this->actingAs($this->uA)->post(route('portal.bookings.store'), $this->datosBooking());
        $ajeno = Booking::withoutGlobalScopes()->create(['vuelo_id' => $this->vuelo->id, 'cliente_id' => $this->b->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
        $this->actingAs($this->uA)->post(route('portal.guias.store', $ajeno->id), ['awb_normalizado' => $this->awb(3000001), 'piezas_declaradas' => 1, 'peso_bruto_kg' => 1, 'peso_cobrable_kg' => 1])->assertNotFound();
        $this->actingAs($this->uA)->get(route('portal.booking', $ajeno->id))->assertNotFound();

        $this->vuelo->cambiarEstado('cerrado');
        $this->actingAs($this->uA)->post(route('portal.bookings.store'), $this->datosBooking())->assertSessionHas('error');
        $this->actingAs($this->uA)->get(route('aereo.bookings.create'))->assertForbidden();
        // Un interno sin el permiso del portal no entra a "Mi carga".
        $this->actingAs($this->crearUsuario('operador'))->get(route('portal.index'))->assertForbidden();
    }

    /** Documentos: el cliente sube a su guia, hay version nueva y el de otro cliente no se alcanza. */
    public function test_el_cliente_sube_documentos_a_su_guia_con_versiones(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->actingAs($this->uA)->post(route('portal.bookings.store'), $this->datosBooking());
        $b = Booking::withoutGlobalScopes()->latest('id')->first();
        $this->actingAs($this->uA)->post(route('portal.guias.store', $b->id), ['awb_normalizado' => $this->awb(1234567), 'piezas_declaradas' => 2, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 12]);
        $g = Guia::withoutGlobalScopes()->where('booking_id', $b->id)->first();
        $url = route('portal.guias.documento', $g->id);
        $this->actingAs($this->uA)->post($url, ['tipo' => 'ccsp', 'archivo' => \Illuminate\Http\UploadedFile::fake()->create('a.pdf', 10)])->assertSessionHasNoErrors();
        $this->actingAs($this->uA)->post($url, ['tipo' => 'ccsp', 'archivo' => \Illuminate\Http\UploadedFile::fake()->create('b.pdf', 10)])->assertSessionHasNoErrors();
        $this->assertSame(2, $g->documentos()->count());
        $this->assertSame('b.pdf', $g->documentoVigente('ccsp')->nombre_original);
        $this->actingAs($this->uA)->post($url, ['tipo' => 'otro', 'archivo' => \Illuminate\Http\UploadedFile::fake()->create('c.pdf', 10)])->assertSessionHasErrors('tipo');
        $this->actingAs($this->uA)->get(route('documentos.descargar', $g->documentoVigente('ccsp')->id))->assertOk();
        $this->actingAs($this->uA)->get(route('portal.booking', $b->id))->assertOk()->assertSee('CCSP');
        $ajeno = $this->externo($this->b);
        $this->actingAs($ajeno)->post($url, ['tipo' => 'ccsp', 'archivo' => \Illuminate\Http\UploadedFile::fake()->create('d.pdf', 10)])->assertNotFound();
    }
}
