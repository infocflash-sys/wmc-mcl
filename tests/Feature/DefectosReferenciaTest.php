<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\TareaIntegracion;
use App\Modulos\Administracion\Servicios\ServicioColaIntegraciones;
use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Hold;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Uld;
use App\Modulos\Aereo\Modelos\UldTipo;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use App\Nucleo\Medidas;
use App\Nucleo\Reglas\FechaPlausible;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/** DEFECTOS DE LA REFERENCIA #9 (ULD abierta), #10 (holds), #14 (fechas), #16 (cola de integraciones) y #17 (unidades). */
class DefectosReferenciaTest extends TestCase
{
    /** Vuelo con un booking y una guia (para ULD y holds). */
    private function vueloConGuia(): array
    {
        $cli = Cliente::create(['codigo' => 'DF' . random_int(100, 999), 'nombre' => 'Cliente defectos', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $a = Aerolinea::firstOrCreate(['codigo_iata' => 'DF'], ['prefijo_awb' => '888', 'nombre' => 'Def Air', 'estado_id' => Estado::idDe('aerolinea', 'activo')]);
        $v = Vuelo::create(['aerolinea_id' => $a->id, 'numero_vuelo' => 'DF' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador')]);
        $b = Booking::create(['vuelo_id' => $v->id, 'cliente_id' => $cli->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'export')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
        $serie = random_int(1000000, 9999999);
        $g = Guia::create(['booking_id' => $b->id, 'awb_normalizado' => '134' . $serie . ($serie % 7), 'piezas_declaradas' => 1, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 10, 'estado_id' => Estado::idDe('guia', 'despachada')]);

        return [$v, $g];
    }

    public function test_9_una_uld_abierta_con_carga_impide_cerrar_el_vuelo(): void
    {
        [$v, $g] = $this->vueloConGuia();
        $tipo = UldTipo::create(['codigo' => 'T' . random_int(1, 999), 'cubierta' => 'MD', 'tara_kg' => 10, 'peso_maximo_kg' => 1000, 'estado_id' => Estado::idDe('uld_tipo', 'activo')]);
        $u = Uld::create(['vuelo_id' => $v->id, 'uld_tipo_id' => $tipo->id, 'numero' => 'AKE' . random_int(10000, 99999), 'estado_id' => Estado::idDe('uld', 'abierta')]);
        $u->cargar($g);
        try {
            $v->cerrar();
            $this->fail('No debio cerrar con una ULD abierta con carga');
        } catch (OperacionNoPermitida $e) {
            $this->assertStringContainsString('ULD abierta', $e->getMessage());
        }
        $u->cambiarEstado('cerrada');
        $v->cambiarEstado('abierto');
        $v->cerrar();
        $this->assertSame('cerrado', $v->fresh()->estado->codigo);
    }

    public function test_10_el_tablero_clasifica_los_holds_abiertos_por_antiguedad(): void
    {
        [, $g] = $this->vueloConGuia();
        $h = Hold::create(['guia_id' => $g->id, 'estado_id' => Estado::idDe('hold', 'informado')]);
        $h->forceFill(['created_at' => now()->subDays(30)])->saveQuietly();
        $r = $this->actingAs($this->crearUsuario('operador'))->get(route('aereo.holds.sin_resolver'));
        $r->assertOk()->assertSee('abandonado');
    }

    public function test_14_cliente_de_prueba_marcado_y_fechas_centinela_rechazadas(): void
    {
        $v = fn ($f) => Validator::make(['f' => $f], ['f' => [new FechaPlausible()]])->passes();
        $this->assertTrue($v('2026-12-18'));
        $this->assertFalse($v('1970-01-01'));
        $this->assertFalse($v('2999-01-01'));
        $c = Cliente::create(['codigo' => 'TEST9', 'nombre' => 'TEST 9', 'es_prueba' => true, 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $this->assertTrue((bool) $c->fresh()->es_prueba);
    }

    public function test_16_la_cola_reintenta_con_espera_creciente_y_pasa_a_manual(): void
    {
        $s = app(ServicioColaIntegraciones::class);
        $this->seed(\Database\Seeders\IntegracionColaSeeder::class);
        $t = $s->fallo('lector_mail', 'msg-1', 'invalid_grant', 3);
        $this->assertSame('reintentando', $t->estado->codigo);
        $primero = $t->proximo_intento_en;
        $t = $s->fallo('lector_mail', 'msg-1', 'invalid_grant', 3);
        $this->assertTrue($t->proximo_intento_en->gt($primero));
        $t = $s->fallo('lector_mail', 'msg-1', 'invalid_grant', 3);
        $this->assertSame('manual', $t->estado->codigo);
        $this->assertNull($t->proximo_intento_en);
        $this->assertSame(1, TareaIntegracion::count());                       // una sola tarea por integracion+referencia
        $g = $this->crearUsuario('gerente');
        $this->actingAs($g)->post(route('administracion.integraciones.cerrar', $t->id), ['como' => 'resuelta', 'motivo' => 'x'])->assertSessionHasErrors('motivo');
        $this->actingAs($g)->post(route('administracion.integraciones.cerrar', $t->id), ['como' => 'resuelta', 'motivo' => 'se renovo el token'])->assertSessionHas('ok');
        $this->assertSame('resuelta', $t->fresh()->estado->codigo);
        $this->actingAs($this->crearUsuario('operador'))->post(route('administracion.integraciones.cerrar', $t->id), ['como' => 'descartada', 'motivo' => 'no corresponde'])->assertForbidden();
    }

    public function test_17_las_libras_y_pulgadas_se_convierten_y_se_guarda_el_original(): void
    {
        $this->assertSame(22.68, round(Medidas::aKg(50, 'lb'), 2));
        $this->assertSame(50.8, Medidas::aCm(20, 'in'));
        $this->assertSame(7.0, Medidas::aKg(7, 'kg'));
    }
}
