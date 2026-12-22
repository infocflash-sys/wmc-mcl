<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Uld;
use App\Modulos\Aereo\Modelos\UldTipo;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Aereo\Servicios\ServicioMoverGuias;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Tests\TestCase;

/** CAMBIO DE VUELO DE GUIAS: reglas de la referencia (mismo cliente, ULD que cambia entera o suelta las guias) y las propias (no despachadas). */
class MoverGuiasTest extends TestCase
{
    /** Vuelo abierto. */
    private function vuelo(): Vuelo
    {
        $v = Vuelo::create(['aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'MV'], ['prefijo_awb' => '556', 'nombre' => 'Mover Air', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'MV' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador')]);
        $v->cambiarEstado('abierto');

        return $v;
    }

    /** Guia pendiente de un cliente en un vuelo. */
    private function guia(Cliente $cli, Vuelo $v, string $awb, string $estado = 'pendiente'): Guia
    {
        $b = Booking::create(['vuelo_id' => $v->id, 'cliente_id' => $cli->id, 'referencia' => 'REF1', 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);

        return Guia::create(['booking_id' => $b->id, 'awb_normalizado' => $awb, 'piezas_declaradas' => 1, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 10, 'estado_id' => Estado::idDe('guia', $estado)]);
    }

    /** Cliente nuevo. */
    private function cliente(): Cliente
    {
        return Cliente::create(['codigo' => 'MG' . random_int(1000, 9999), 'nombre' => 'Cliente mover', 'estado_id' => Estado::idDe('cliente', 'activo')]);
    }

    /** La guia pasa a un booking del vuelo destino (mismo cliente, tipo y referencia) y queda el motivo en la auditoria. */
    public function test_mueve_la_guia_y_audita_el_motivo(): void
    {
        $cli = $this->cliente();
        [$a, $b] = [$this->vuelo(), $this->vuelo()];
        $g = $this->guia($cli, $a, '55600000001');

        $r = app(ServicioMoverGuias::class)->mover([$g->id], $b, 'El cliente cambió de vuelo');

        $this->assertSame(1, $r['movidas']);
        $nuevo = Booking::withoutGlobalScopes()->find($g->fresh()->booking_id);
        $this->assertSame($b->id, (int) $nuevo->vuelo_id);
        $this->assertSame($cli->id, (int) $nuevo->cliente_id);
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'mover_vuelo', 'entidad' => 'aereo_guias', 'entidad_id' => $g->id, 'motivo' => 'El cliente cambió de vuelo']);
    }

    /** Reglas: motivo obligatorio, mismo cliente, no despachada y no al mismo vuelo. */
    public function test_rechaza_lo_que_no_corresponde(): void
    {
        [$a, $b] = [$this->vuelo(), $this->vuelo()];
        $uno = $this->guia($this->cliente(), $a, '55600000002');
        $otro = $this->guia($this->cliente(), $a, '55600000003');
        $despachada = $this->guia($this->cliente(), $a, '55600000004', 'despachada');
        $s = app(ServicioMoverGuias::class);

        foreach ([[[$uno->id], $b, ' '], [[$uno->id, $otro->id], $b, 'x'], [[$despachada->id], $b, 'x'], [[$uno->id], $a, 'x']] as [$ids, $vuelo, $motivo]) {
            try {
                $s->mover($ids, $vuelo, $motivo);
                $this->fail('Acepto un cambio que no corresponde');
            } catch (OperacionNoPermitida) {
                $this->assertTrue(true);
            }
        }
        $this->assertSame($a->id, (int) Booking::withoutGlobalScopes()->find($uno->fresh()->booking_id)->vuelo_id);
    }

    /** La ULD cambia de vuelo si se mudan todas sus guias; si se muda solo una, esa guia sale de la ULD. */
    public function test_la_uld_se_muda_entera_o_suelta_las_guias(): void
    {
        $cli = $this->cliente();
        [$a, $b] = [$this->vuelo(), $this->vuelo()];
        $tipo = UldTipo::firstOrCreate(['codigo' => 'MVT'], ['cubierta' => 'MD', 'tara_kg' => 100, 'peso_maximo_kg' => 5000, 'estado_id' => Estado::idDe('uld_tipo', 'activo')]);
        $uld = Uld::create(['vuelo_id' => $a->id, 'uld_tipo_id' => $tipo->id, 'numero' => 'MVU' . random_int(10000, 99999), 'estado_id' => Estado::idDe('uld', 'abierta')]);
        [$g1, $g2] = [$this->guia($cli, $a, '55600000005'), $this->guia($cli, $a, '55600000006')];
        $uld->cargar($g1);
        $uld->cargar($g2);
        $s = app(ServicioMoverGuias::class);

        $parcial = $s->mover([$g1->id], $b, 'parcial');
        $this->assertSame([$uld->numero], $parcial['ulds_con_guias_quitadas']);
        $this->assertSame([$g2->id], $uld->fresh()->cargas()->pluck('guia_id')->all());
        $this->assertSame($a->id, (int) $uld->fresh()->vuelo_id);

        $entera = $s->mover([$g2->id], $b, 'entera');
        $this->assertSame([$uld->numero], $entera['ulds_movidas']);
        $this->assertSame($b->id, (int) $uld->fresh()->vuelo_id);
    }
}
