<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Bulto;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Recepcion;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\TipoCarga;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/**
 * Pantallas del modulo aereo: el circuito completo recorrido por HTTP (como lo hace una persona),
 * permisos, y las reglas nuevas que corrigen defectos de la plataforma de referencia.
 */
class AereoPantallasTest extends TestCase
{
    private function aerolinea(): Aerolinea
    {
        return Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')]);
    }

    private function cliente(): Cliente
    {
        return Cliente::firstOrCreate(['codigo' => 'EXPRESS'], ['nombre' => 'Express Line', 'estado_id' => Estado::idDe('cliente', 'activo')]);
    }

    /** Crea un vuelo por la pantalla (hora local de Miami) y lo abre. */
    private function vueloAbierto($admin): Vuelo
    {
        $this->actingAs($admin)->post(route('aereo.vuelos.store'), [
            'aerolinea_id' => $this->aerolinea()->id, 'numero_vuelo' => 'av123',
            'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'),
            'salida_programada' => '2030-01-15T10:00', 'corte_documentos' => '2030-01-15T06:00',
        ])->assertRedirect();
        $vuelo = Vuelo::firstOrFail();
        $this->actingAs($admin)->post(route('aereo.vuelos.accion', $vuelo->id), ['accion' => 'abrir'])->assertRedirect();

        return $vuelo->fresh();
    }

    private function booking(Vuelo $vuelo, string $tipo = 'ecommerce'): Booking
    {
        $b = new Booking(['vuelo_id' => $vuelo->id, 'cliente_id' => $this->cliente()->id, 'tipo_booking_id' => TipoBooking::where('codigo', $tipo)->value('id')]);
        $b->estado_id = Estado::idDe('booking', 'solicitado');
        $b->save();

        return $b;
    }

    public function test_el_panel_y_los_listados_cargan_para_el_administrador(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->get(route('panel'))->assertOk()->assertSee('Vuelos operativos');
        foreach (['vuelos', 'bookings', 'guias', 'recepciones'] as $r) {
            $this->actingAs($admin)->get(route("aereo.$r.index"))->assertOk();
        }
    }

    public function test_el_vuelo_guarda_en_utc_y_muestra_la_hora_local_del_aeropuerto(): void
    {
        $vuelo = $this->vueloAbierto($this->crearUsuario('administrador'));

        // Miami en enero = UTC-5: 10:00 local => 15:00 UTC en la base.
        $this->assertSame('2030-01-15 15:00:00', $vuelo->salida_programada->format('Y-m-d H:i:s'));
        $this->assertSame('10:00', $vuelo->salidaLocal()->format('H:i'));
        $this->assertSame('AV123', $vuelo->numero_vuelo);
        $this->actingAs($this->crearUsuario('administrador'))->get(route('aereo.vuelos.show', $vuelo->id))->assertOk()->assertSee('AV123');
    }

    public function test_el_corte_posterior_a_la_salida_se_rechaza(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('aereo.vuelos.store'), [
            'aerolinea_id' => $this->aerolinea()->id, 'numero_vuelo' => 'AV9',
            'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'),
            'salida_programada' => '2030-01-15T10:00', 'corte_documentos' => '2030-01-15T11:00',
        ])->assertSessionHasErrors('corte_documentos');
        $this->assertSame(0, Vuelo::count());
    }

    public function test_la_guia_valida_prefijo_y_digito_verificador_del_awb(): void
    {
        $admin = $this->crearUsuario('administrador');
        $booking = $this->booking($this->vueloAbierto($admin));
        $base = ['booking_id' => $booking->id, 'piezas_declaradas' => 2, 'peso_bruto_kg' => 50, 'peso_cobrable_kg' => 60];

        // Prefijo de otra aerolinea, digito verificador malo y formato corto: los tres se rechazan.
        foreach (['999-12345675', '134-12345676', '134-123'] as $malo) {
            $this->actingAs($admin)->post(route('aereo.guias.store'), $base + ['awb_normalizado' => $malo])->assertSessionHasErrors('awb_normalizado');
        }
        $this->assertSame(0, Guia::count());

        $this->actingAs($admin)->post(route('aereo.guias.store'), $base + ['awb_normalizado' => '134-12345675'])->assertRedirect();
        $this->assertSame('13412345675', Guia::firstOrFail()->awb_normalizado);

        // La misma guia dos veces en el mismo booking no se admite.
        $this->actingAs($admin)->post(route('aereo.guias.store'), $base + ['awb_normalizado' => '13412345675'])->assertSessionHasErrors('awb_normalizado');
    }

    public function test_circuito_completo_por_pantallas_hasta_cerrar_el_vuelo(): void
    {
        $admin = $this->crearUsuario('administrador');
        $vuelo = $this->vueloAbierto($admin);
        $booking = $this->booking($vuelo);
        $this->actingAs($admin)->post(route('aereo.guias.store'), ['booking_id' => $booking->id, 'awb_normalizado' => '134-12345675', 'piezas_declaradas' => 3, 'peso_bruto_kg' => 90, 'peso_cobrable_kg' => 100]);
        $guia = Guia::firstOrFail();

        // Con la guia sin despachar el vuelo NO cierra (defecto #4) y el mensaje nombra la guia.
        $this->actingAs($admin)->post(route('aereo.vuelos.accion', $vuelo->id), ['accion' => 'cerrar'])->assertSessionHas('error');
        $this->assertTrue($vuelo->fresh()->estaOperativo());

        // Recepcion: 3 bultos de una vez; la guia queda recibida.
        $this->actingAs($admin)->post(route('aereo.recepciones.store'), ['guia_id' => $guia->id, 'tipo_carga_id' => TipoCarga::where('codigo', 'loose')->value('id')])->assertRedirect();
        $recepcion = Recepcion::firstOrFail();
        $this->actingAs($admin)->post(route('aereo.recepciones.bultos', $recepcion->id), ['numero_inicial' => 1, 'cantidad' => 3, 'peso_kg' => 30])->assertSessionHas('ok');
        $this->assertSame('kg', \App\Modulos\Aereo\Modelos\Bulto::withoutGlobalScopes()->latest('id')->first()->peso_unidad);   // defecto #17: queda el original y su unidad
        $this->assertEquals(30, \App\Modulos\Aereo\Modelos\Bulto::withoutGlobalScopes()->latest('id')->first()->peso_original);
        $this->assertTrue($guia->fresh()->estaEn('recibida'));
        $this->actingAs($admin)->get(route('aereo.recepciones.show', $recepcion->id))->assertOk();

        $this->actingAs($admin)->post(route('aereo.recepciones.accion', $recepcion->id), ['accion' => 'completar'])->assertSessionHas('ok');
        $this->actingAs($admin)->post(route('aereo.guias.accion', $guia->id), ['accion' => 'despachar'])->assertSessionHas('ok');
        $this->assertTrue($booking->fresh()->estaEn('despachado'));

        $this->actingAs($admin)->post(route('aereo.vuelos.accion', $vuelo->id), ['accion' => 'cerrar'])->assertSessionHas('ok');
        $this->assertTrue($vuelo->fresh()->estaEn('cerrado'));
        $this->actingAs($admin)->get(route('aereo.guias.show', $guia->id))->assertOk()->assertSee('Despachada');
    }

    public function test_acciones_con_motivo_obligatorio_y_sin_ruta_de_borrado(): void
    {
        $admin = $this->crearUsuario('administrador');
        $vuelo = $this->vueloAbierto($admin);

        $this->actingAs($admin)->post(route('aereo.vuelos.accion', $vuelo->id), ['accion' => 'cancelar'])->assertSessionHas('error');
        $this->assertTrue($vuelo->fresh()->estaEn('abierto'));
        $this->actingAs($admin)->post(route('aereo.vuelos.accion', $vuelo->id), ['accion' => 'cancelar', 'motivo' => 'Vuelo suspendido por la aerolínea'])->assertSessionHas('ok');
        $this->assertTrue($vuelo->fresh()->estaEn('cancelado'));

        // Nunca existe un DELETE en el modulo.
        $this->actingAs($admin)->delete('/aereo/vuelos/' . $vuelo->id)->assertStatus(405);
    }

    public function test_cancelar_un_booking_cancela_sus_guias_y_no_se_crean_bookings_en_vuelos_cerrados(): void
    {
        $admin = $this->crearUsuario('administrador');
        $vuelo = $this->vueloAbierto($admin);
        $booking = $this->booking($vuelo);
        $this->actingAs($admin)->post(route('aereo.guias.store'), ['booking_id' => $booking->id, 'awb_normalizado' => '134-12345675', 'piezas_declaradas' => 1, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 10]);

        $this->actingAs($admin)->post(route('aereo.bookings.accion', $booking->id), ['accion' => 'cancelar', 'motivo' => 'Cliente desistió'])->assertSessionHas('ok');
        $this->assertTrue($booking->fresh()->estaEn('cancelado'));
        $this->assertTrue(Guia::firstOrFail()->estaEn('cancelada'));

        // Vuelo cancelado: no admite bookings (por pantalla y por modelo).
        $this->actingAs($admin)->post(route('aereo.vuelos.accion', $vuelo->id), ['accion' => 'cancelar', 'motivo' => 'Sin carga']);
        $this->actingAs($admin)->post(route('aereo.bookings.store'), ['vuelo_id' => $vuelo->id, 'cliente_id' => $this->cliente()->id, 'tipo_booking_id' => TipoBooking::first()->id])->assertSessionHas('error');
        $this->assertSame(1, Booking::count());
    }

    public function test_no_se_reciben_mas_bultos_que_las_piezas_ni_numeros_repetidos(): void
    {
        $admin = $this->crearUsuario('administrador');
        $booking = $this->booking($this->vueloAbierto($admin));
        $this->actingAs($admin)->post(route('aereo.guias.store'), ['booking_id' => $booking->id, 'awb_normalizado' => '134-12345675', 'piezas_declaradas' => 2, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 10]);
        $guia = Guia::firstOrFail();
        $this->actingAs($admin)->post(route('aereo.recepciones.store'), ['guia_id' => $guia->id, 'tipo_carga_id' => TipoCarga::first()->id]);
        $recepcion = Recepcion::firstOrFail();

        // 3 bultos para una guia de 2 piezas: todo o nada (no queda ninguno).
        $this->actingAs($admin)->post(route('aereo.recepciones.bultos', $recepcion->id), ['numero_inicial' => 1, 'cantidad' => 3])->assertSessionHas('error');
        $this->assertSame(0, Bulto::count());

        $this->actingAs($admin)->post(route('aereo.recepciones.bultos', $recepcion->id), ['numero_inicial' => 1, 'cantidad' => 1])->assertSessionHas('ok');
        $this->actingAs($admin)->post(route('aereo.recepciones.bultos', $recepcion->id), ['numero_inicial' => 1, 'cantidad' => 1])->assertSessionHasErrors('numero_inicial');

        // Anular no borra: el bulto queda 'anulado' con motivo y la guia vuelve a pendiente.
        $bulto = Bulto::firstOrFail();
        $this->actingAs($admin)->post(route('aereo.recepciones.bultos.anular', [$recepcion->id, $bulto->id]), ['motivo' => 'Error de lectura'])->assertSessionHas('ok');
        $this->assertTrue($bulto->fresh()->estaEn('anulado'));
        $this->assertTrue($guia->fresh()->estaEn('pendiente'));
        $this->assertSame(1, Bulto::count());
    }

    public function test_el_peso_cobrable_atipico_solo_lo_aprueba_quien_tiene_el_permiso(): void
    {
        $admin = $this->crearUsuario('administrador');
        $operador = $this->crearUsuario('operador');
        $booking = $this->booking($this->vueloAbierto($admin));
        $datos = ['booking_id' => $booking->id, 'awb_normalizado' => '134-12345675', 'piezas_declaradas' => 1, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 500];

        $this->actingAs($operador)->post(route('aereo.guias.store'), $datos)->assertSessionHasErrors('peso_cobrable_kg');
        $this->assertSame(0, Guia::count());

        $guia = new Guia(['booking_id' => $booking->id, 'awb_normalizado' => '13412345675', 'piezas_declaradas' => 1, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 20]);
        $guia->estado_id = Estado::idDe('guia', 'pendiente');
        $guia->save();

        $this->actingAs($operador)->post(route('aereo.guias.aprobar_cobrable', $guia->id), ['motivo' => 'x'])->assertForbidden();
        $this->actingAs($admin)->post(route('aereo.guias.aprobar_cobrable', $guia->id), ['motivo' => 'Carga voluminosa verificada'])->assertRedirect();
        $this->assertTrue($guia->fresh()->peso_cobrable_aprobado);
    }

    public function test_el_gerente_solo_consulta(): void
    {
        $admin = $this->crearUsuario('administrador');
        $vuelo = $this->vueloAbierto($admin);
        $gerente = $this->crearUsuario('gerente');

        $this->actingAs($gerente)->get(route('aereo.vuelos.show', $vuelo->id))->assertOk()->assertDontSee('Cerrar vuelo');
        $this->actingAs($gerente)->get(route('aereo.vuelos.create'))->assertForbidden();
        $this->actingAs($gerente)->post(route('aereo.vuelos.accion', $vuelo->id), ['accion' => 'cerrar'])->assertForbidden();
    }
}
