<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Uld;
use App\Modulos\Aereo\Modelos\UldGuia;
use App\Modulos\Aereo\Modelos\UldTipo;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** ARMADO DE ULD: cargar/quitar guias del mismo vuelo, peso maximo, sin duplicados, cerrar/reabrir, pantallas y permisos. */
class UldsTest extends TestCase
{
    /** Vuelo abierto con una guia de $kg kilos y una ULD PMC abierta (tara 120, maximo 4500). */
    private function escenario(float $kg = 1000, ?Vuelo $vuelo = null): array
    {
        $vuelo ??= $this->vuelo();
        $c = Cliente::firstOrCreate(['codigo' => 'ULDC'], ['nombre' => 'Cliente uld', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $b = Booking::create(['vuelo_id' => $vuelo->id, 'cliente_id' => $c->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
        $g = Guia::create(['booking_id' => $b->id, 'awb_normalizado' => $this->awb(), 'piezas_declaradas' => 4, 'peso_bruto_kg' => $kg, 'peso_cobrable_kg' => $kg, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
        $tipo = UldTipo::where(['codigo' => 'PMC', 'cubierta' => 'LD'])->firstOrFail();
        $u = Uld::create(['vuelo_id' => $vuelo->id, 'uld_tipo_id' => $tipo->id, 'numero' => 'PMC' . random_int(10000, 99999) . 'AV', 'estado_id' => Estado::idDe('uld', 'abierta')]);

        return [$u, $g, $vuelo];
    }

    /** AWB valido al azar: prefijo 134, serie de 7 digitos y digito verificador (serie mod 7). */
    private function awb(): string
    {
        $serie = random_int(1000000, 9999999);

        return "134-{$serie}" . ($serie % 7);
    }

    /** Vuelo abierto de prueba. */
    private function vuelo(): Vuelo
    {
        $v = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'AV' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $v->cambiarEstado('abierto');

        return $v;
    }

    public function test_carga_quita_y_respeta_vuelo_duplicado_y_peso_maximo(): void
    {
        $this->crearUsuario('administrador');
        [$u, $g, $vuelo] = $this->escenario(1000);
        $carga = $u->cargar($g);
        $this->assertSame(1120.0, $u->pesoBrutoKg());                              // 1000 + tara 120
        $this->assertThrows(fn () => $u->cargar($g), OperacionNoPermitida::class);   // duplicada

        [, $otra] = $this->escenario(100);                                         // guia de OTRO vuelo
        $this->assertThrows(fn () => $u->cargar($otra), OperacionNoPermitida::class);
        [, $pesada] = $this->escenario(4000, $vuelo);                               // 1120 + 4000 > 4500
        $this->assertThrows(fn () => $u->cargar($pesada), OperacionNoPermitida::class);

        $u->quitar($carga, 'Se cargó por error');
        $this->assertSame(0, $u->cargas()->count());
        $this->assertDatabaseHas('aereo_uld_guias', ['id' => $carga->id, 'es_activa' => null]);   // queda de historial
        $u->cargar($g);                                                              // se puede volver a cargar
        $this->assertSame(2, UldGuia::where('guia_id', $g->id)->count());
        $error = $this->intentarSql(fn () => DB::table('aereo_uld_guias')->insert(['uld_id' => $u->id, 'guia_id' => $g->id, 'es_activa' => 1, 'estado_id' => Estado::idDe('uld_guia', 'activa'), 'created_at' => now(), 'updated_at' => now()]));
        $this->assertStringContainsString('Duplicate', (string) $error);
    }

    public function test_pantallas_cerrar_reabrir_y_permisos(): void
    {
        $admin = $this->crearUsuario('administrador');
        [$u, $g] = $this->escenario();
        $this->actingAs($admin)->get(route('aereo.ulds.index'))->assertOk()->assertSee('ULD armadas');
        $this->actingAs($admin)->get(route('aereo.ulds.show', $u->id))->assertOk()->assertSee($u->numero);
        $this->actingAs($admin)->post(route('aereo.ulds.accion', [$u->id, 'cerrar']))->assertSessionHas('error');   // vacia
        $this->actingAs($admin)->post(route('aereo.ulds.cargar', $u->id), ['guia_id' => $g->id])->assertSessionHas('ok');
        $this->actingAs($admin)->post(route('aereo.ulds.accion', [$u->id, 'cerrar']))->assertSessionHas('ok');
        $this->assertTrue($u->fresh()->estaEn('cerrada'));
        $this->actingAs($admin)->post(route('aereo.ulds.cargar', $u->id), ['guia_id' => $g->id])->assertSessionHas('error');   // cerrada
        $this->actingAs($admin)->post(route('aereo.ulds.accion', [$u->id, 'reabrir']), [])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('aereo.ulds.accion', [$u->id, 'reabrir']), ['motivo' => 'Falto una guia'])->assertSessionHas('ok');
        $this->actingAs($this->crearUsuario('gerente'))->post(route('aereo.ulds.accion', [$u->id, 'cerrar']))->assertForbidden();
    }
}
