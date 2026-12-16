<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Recepcion;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\TipoCarga;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Modulos\Maestros\Modelos\EmpresaTransporte;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** EMPRESAS DE TRANSPORTE: normalizacion de nombres, sin duplicados por variantes y enlace desde la recepcion (nueva o existente). */
class EmpresasTransporteTest extends TestCase
{
    public function test_variantes_del_mismo_nombre_son_una_sola_empresa(): void
    {
        $this->assertSame('GEOP', EmpresaTransporte::normalizar('GEO & P'));
        $this->assertSame('GEOP', EmpresaTransporte::normalizar('geo&p'));
        $a = EmpresaTransporte::buscarOCrear('GEO&P');
        $b = EmpresaTransporte::buscarOCrear('GEO & P');
        $this->assertSame($a->id, $b->id);
        $this->assertSame(1, EmpresaTransporte::count());
        $this->assertNull(EmpresaTransporte::buscarOCrear('  '));
    }

    public function test_la_recepcion_guarda_la_empresa_elegida_o_crea_una_nueva_sin_duplicar(): void
    {
        $admin = $this->crearUsuario('administrador');
        $c = Cliente::create(['codigo' => 'EMP', 'nombre' => 'Cliente EMP', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $v = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'AV123', 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $v->cambiarEstado('abierto');
        $b = Booking::create(['vuelo_id' => $v->id, 'cliente_id' => $c->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
        $g = Guia::create(['booking_id' => $b->id, 'awb_normalizado' => '13412345675', 'piezas_declaradas' => 5, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 12, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
        $tipo = TipoCarga::conEstado('activo')->value('id');

        $existente = EmpresaTransporte::buscarOCrear('GEO&P');
        $this->actingAs($admin)->post(route('aereo.recepciones.store'), ['guia_id' => $g->id, 'tipo_carga_id' => $tipo, 'empresa_transporte_nueva' => 'geo & p'])->assertSessionHasNoErrors();
        $this->assertSame($existente->id, Recepcion::firstOrFail()->empresa_transporte_id);
        $this->assertSame(1, EmpresaTransporte::count());

        $this->actingAs($admin)->get(route('aereo.recepciones.create', ['guia' => $g->id]))->assertOk()->assertSee('GEO&amp;P', false);
        $this->actingAs($admin)->get(route('aereo.recepciones.show', Recepcion::firstOrFail()->id))->assertOk()->assertSee('Empresa de transporte');
    }
}
