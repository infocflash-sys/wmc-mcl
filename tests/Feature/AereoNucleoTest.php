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
use App\Nucleo\Excepciones\OperacionNoPermitida;
use App\Nucleo\Excepciones\TransicionNoPermitida;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Nucleo aereo: circuito vuelo -> booking -> guia -> recepcion -> bultos -> despacho -> cierre,
 * y los defectos de la plataforma de referencia que aqui quedan corregidos.
 */
class AereoNucleoTest extends TestCase
{
    /** Arma un vuelo abierto con un booking y una guia de $piezas piezas. */
    private function escenario(string $tipoBooking = 'ecommerce', int $piezas = 3, string $awb = '134-12345675'): array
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
        $booking = Booking::create([
            'vuelo_id' => $vuelo->id,
            'cliente_id' => $cliente->id,
            'tipo_booking_id' => TipoBooking::where('codigo', $tipoBooking)->value('id'),
            'estado_id' => Estado::idDe('booking', 'solicitado'),
        ]);
        $guia = Guia::create([
            'booking_id' => $booking->id,
            'awb_normalizado' => $awb,
            'piezas_declaradas' => $piezas,
            'peso_bruto_kg' => 100,
            'peso_cobrable_kg' => 120,
            'estado_id' => Estado::idDe('guia', 'pendiente'),
        ]);

        return [$vuelo, $booking, $guia];
    }

    private function recibir(Guia $guia, int $bultos): Recepcion
    {
        $recepcion = Recepcion::create([
            'guia_id' => $guia->id,
            'tipo_carga_id' => TipoCarga::where('codigo', 'loose')->value('id'),
            'estado_id' => Estado::idDe('recepcion', 'pendiente_fisica'),
        ]);
        for ($n = 1; $n <= $bultos; $n++) {
            Bulto::create(['recepcion_id' => $recepcion->id, 'numero_pieza' => $n, 'estado_id' => Estado::idDe('bulto', 'recibido')]);
        }

        return $recepcion->fresh();
    }

    public function test_circuito_completo_hasta_cerrar_el_vuelo(): void
    {
        [$vuelo, $booking, $guia] = $this->escenario();

        $recepcion = $this->recibir($guia, 3);
        $this->assertTrue($guia->fresh()->estaEn('recibida'));
        $this->assertTrue($recepcion->estaEn('en_fisica'));
        $this->assertTrue($booking->fresh()->estaEn('en_proceso'));          // el booking avanza solo

        $recepcion->completar();
        $this->assertTrue($recepcion->fresh()->estaEn('completa'));

        $guia->fresh()->despachar();
        $this->assertTrue($guia->fresh()->estaEn('despachada'));
        $this->assertTrue($booking->fresh()->estaEn('despachado'));           // ultima guia despachada => booking despachado

        $vuelo->fresh()->cerrar('Despacho administrativo');
        $this->assertTrue($vuelo->fresh()->estaEn('cerrado'));
        $this->assertSame(['abierto', 'cerrado'], [
            Estado::find($vuelo->historialEstados()->skip(1)->first()->estado_nuevo_id)->codigo,
            Estado::find($vuelo->historialEstados()->first()->estado_nuevo_id)->codigo,
        ]);
    }

    public function test_no_se_puede_cerrar_un_vuelo_con_guias_sin_despachar(): void
    {
        [$vuelo, , $guia] = $this->escenario(awb: '134-87654321');

        try {
            $vuelo->cerrar();
            $this->fail('Cerro un vuelo con guias pendientes.');
        } catch (OperacionNoPermitida $e) {
            $this->assertStringContainsString('1 guia(s) sin despachar', $e->getMessage());
            $this->assertStringContainsString($guia->awb_normalizado, $e->getMessage());
        }
        $this->assertTrue($vuelo->fresh()->estaEn('abierto'));
    }

    public function test_una_guia_cancelada_no_impide_cerrar_el_vuelo(): void
    {
        [$vuelo, , $guia] = $this->escenario();

        $guia->cancelar('Cliente la retiro');
        $vuelo->cerrar();

        $this->assertTrue($vuelo->fresh()->estaEn('cerrado'));
        $this->assertTrue($guia->fresh()->estaEn('cancelada'));
    }

    public function test_recepcion_incompleta_no_se_completa_y_el_cierre_forzado_exige_motivo(): void
    {
        [, , $guia] = $this->escenario(piezas: 5);
        $recepcion = $this->recibir($guia, 3);

        $this->assertTrue($guia->fresh()->estaEn('recibida_parcial'));

        try { $recepcion->completar(); $this->fail('Completo con piezas faltantes'); } catch (OperacionNoPermitida $e) { $this->assertStringContainsString('faltan 2', $e->getMessage()); }
        try { $recepcion->forzarCierre(''); $this->fail('Forzo sin motivo'); } catch (TransicionNoPermitida) { $this->assertTrue(true); }

        $recepcion->forzarCierre('Faltante informado por el chofer');
        $this->assertTrue($recepcion->fresh()->estaEn('forzada'));
    }

    public function test_anular_un_bulto_no_lo_borra_y_la_guia_recalcula(): void
    {
        [, , $guia] = $this->escenario(piezas: 2);
        $recepcion = $this->recibir($guia, 2);
        $this->assertTrue($guia->fresh()->estaEn('recibida'));

        $bulto = $recepcion->bultos()->first();
        $bulto->anular('Bulto dañado, se rechaza');

        $this->assertTrue($bulto->fresh()->estaEn('anulado'));
        $this->assertTrue($guia->fresh()->estaEn('recibida_parcial'));
        $this->assertDatabaseHas('aereo_bultos', ['id' => $bulto->id]);                     // sigue existiendo
        $this->assertNotNull($this->intentarSql(fn () => DB::table('aereo_bultos')->where('id', $bulto->id)->delete()));
    }

    public function test_no_se_agregan_bultos_a_una_recepcion_cerrada(): void
    {
        [, , $guia] = $this->escenario(piezas: 1);
        $recepcion = $this->recibir($guia, 1);
        $recepcion->completar();

        $this->expectException(OperacionNoPermitida::class);
        Bulto::create(['recepcion_id' => $recepcion->id, 'numero_pieza' => 2, 'estado_id' => Estado::idDe('bulto', 'recibido')]);
    }

    public function test_despacho_exige_recepcion_salvo_tipos_que_no_la_requieren(): void
    {
        [, , $guiaEcom] = $this->escenario('ecommerce', awb: '134-11111111');
        [, , $guiaExport] = $this->escenario('export', awb: '134-22222222');

        try { $guiaEcom->despachar(); $this->fail('Despacho sin recepcion'); } catch (OperacionNoPermitida) { $this->assertTrue(true); }

        $guiaExport->despachar();                                              // export: no requiere recepcion fisica
        $this->assertTrue($guiaExport->fresh()->estaEn('despachada'));
    }

    public function test_no_se_despacha_en_un_vuelo_cancelado(): void
    {
        [$vuelo, , $guia] = $this->escenario(piezas: 1);
        $this->recibir($guia, 1);
        $vuelo->cambiarEstado('cancelado', 'Vuelo suspendido');

        $this->expectException(OperacionNoPermitida::class);
        $guia->fresh()->despachar();
    }

    public function test_deshacer_un_despacho_exige_motivo_y_el_booking_retrocede(): void
    {
        [, $booking, $guia] = $this->escenario(piezas: 1);
        $this->recibir($guia, 1);
        $guia->fresh()->despachar();
        $this->assertTrue($booking->fresh()->estaEn('despachado'));

        try { $guia->fresh()->deshacerDespacho(''); $this->fail('Deshizo sin motivo'); } catch (TransicionNoPermitida) { $this->assertTrue(true); }

        $guia->fresh()->deshacerDespacho('Se despacho por error');
        $this->assertTrue($guia->fresh()->estaEn('recibida'));
        $this->assertTrue($booking->fresh()->estaEn('en_proceso'));
    }

    public function test_peso_cobrable_absurdo_se_rechaza_salvo_aprobacion(): void
    {
        [, $booking] = $this->escenario();
        $datos = ['booking_id' => $booking->id, 'awb_normalizado' => '134-33333333', 'piezas_declaradas' => 1,
            'peso_bruto_kg' => 2885, 'peso_cobrable_kg' => 276466, 'estado_id' => Estado::idDe('guia', 'pendiente')];

        try { Guia::create($datos); $this->fail('Acepto un peso cobrable absurdo'); } catch (OperacionNoPermitida) { $this->assertTrue(true); }

        $guia = Guia::create([...$datos, 'peso_cobrable_aprobado' => true]);
        $this->assertTrue($guia->exists);
    }

    public function test_el_awb_se_normaliza_y_la_base_valida_su_formato(): void
    {
        [, $booking, $guia] = $this->escenario(awb: '134-12345675');
        $this->assertSame('13412345675', $guia->awb_normalizado);

        $mensaje = $this->intentarSql(fn () => Guia::create([
            'booking_id' => $booking->id, 'awb_normalizado' => '12-34', 'piezas_declaradas' => 1, 'estado_id' => Estado::idDe('guia', 'pendiente'),
        ]));
        $this->assertNotNull($mensaje, 'La base acepto un AWB que no tiene 11 digitos.');
    }

    public function test_la_misma_guia_no_se_repite_en_un_booking_pero_si_en_otro_split(): void
    {
        [$vuelo, $booking, $guia] = $this->escenario(awb: '134-44444444');

        $duplicada = $this->intentarSql(fn () => Guia::create([
            'booking_id' => $booking->id, 'awb_normalizado' => '134-44444444', 'piezas_declaradas' => 1, 'estado_id' => Estado::idDe('guia', 'pendiente'),
        ]));
        $this->assertNotNull($duplicada);

        // Split: la misma guia viaja en otro vuelo (otro booking): permitido.
        [, , $otra] = $this->escenario(awb: '134-44444444');
        $this->assertSame($guia->awb_normalizado, $otra->awb_normalizado);
    }

    public function test_reglas_de_integridad_del_vuelo_en_la_base(): void
    {
        [$vuelo] = $this->escenario();
        $mia = Aeropuerto::where('codigo_iata', 'MIA')->value('id');

        $mismoOrigenDestino = $this->intentarSql(fn () => $vuelo->replicate()->fill([
            'numero_vuelo' => 'XX1', 'origen_aeropuerto_id' => $mia, 'destino_aeropuerto_id' => $mia,
        ])->save());
        $this->assertNotNull($mismoOrigenDestino, 'Acepto origen = destino');

        $corteTardio = $this->intentarSql(fn () => $vuelo->replicate()->fill([
            'numero_vuelo' => 'XX2', 'corte_documentos' => now()->addDays(5),
        ])->save());
        $this->assertNotNull($corteTardio, 'Acepto un corte posterior a la salida');
    }

    public function test_el_vuelo_no_puede_saltar_etapas(): void
    {
        [$vuelo] = $this->escenario();
        $borrador = Vuelo::create([
            'aerolinea_id' => $vuelo->aerolinea_id, 'numero_vuelo' => 'ZZ9', 'origen_aeropuerto_id' => $vuelo->origen_aeropuerto_id,
            'destino_aeropuerto_id' => $vuelo->destino_aeropuerto_id, 'salida_programada' => now()->addDays(2),
            'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);

        $this->expectException(TransicionNoPermitida::class);
        $borrador->cambiarEstado('cerrado', 'saltando etapas');          // borrador -> cerrado no esta declarado
    }
}
