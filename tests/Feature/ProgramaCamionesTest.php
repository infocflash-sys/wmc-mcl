<?php

namespace Tests\Feature;

use App\Modulos\Transporte\Modelos\Aviso;
use App\Modulos\Transporte\Modelos\Llegada;
use App\Modulos\Transporte\Modelos\Proveedor;
use App\Modulos\Transporte\Servicios\PlanCamiones;
use App\Modulos\Transporte\Servicios\ServicioPrograma;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Pruebas del PROGRAMA DE CAMIONES: reglas puras (asignacion, turnos, cambios), pedido y envio con motivo, y avisos sin repetir.
 */
class ProgramaCamionesTest extends TestCase
{
    /** Proveedor de prueba. */
    private function proveedor(): Proveedor
    {
        return Proveedor::firstOrCreate(['codigo' => 'COTX'], ['nombre' => 'C.O. Transportation', 'estado_id' => Estado::idDe('trp_proveedor', 'activa')]);
    }

    /** La llegada se une al camion libre mas cercano en hora y el turno empieza en la hora mas tardia. */
    public function test_asignacion_y_turnos(): void
    {
        $camiones = [['id' => 1, 'hora' => '07:00', 'equipo' => 'bup', 'proveedor_id' => 1], ['id' => 2, 'hora' => '13:00', 'equipo' => 'loose', 'proveedor_id' => 1]];
        $llegadas = [['id' => 10, 'hora' => '07:25', 'proveedor_id' => 1, 'camion_dia_id' => null, 'chofer_nombre' => 'Kemel Cárdenas'],
            ['id' => 11, 'hora' => '12:50', 'proveedor_id' => 1, 'camion_dia_id' => null, 'chofer_nombre' => 'Kemel Cárdenas']];

        $asig = PlanCamiones::asignar($camiones, $llegadas);
        $this->assertSame(10, $asig[1]['id']);
        $this->assertArrayNotHasKey(2, $asig, 'el mismo chofer marcando dos veces cuenta una sola');

        $t = PlanCamiones::turnos($camiones, $llegadas, 10, 10);
        $this->assertSame(['07:25', '17:25', true, 25], [$t[0]['entra'], $t[0]['sale'], $t[0]['tarde'], $t[0]['atraso_min']]);
        $this->assertSame('13:00', $t[1]['entra'], 'sin llegada el turno es el pedido');
    }

    /** Un cambio se compara contra lo enviado: igual, cambiado, nuevo y cancelado. */
    public function test_diferencias_contra_lo_enviado(): void
    {
        $plan = [['hora' => '07:00', 'equipo' => 'bup', 'proveedor_id' => 1], ['hora' => '13:00', 'equipo' => 'flat', 'proveedor_id' => 1], ['hora' => '18:00', 'equipo' => 'loose', 'proveedor_id' => 2]];
        $hoy = [['id' => 1, 'hora' => '07:00', 'equipo' => 'bup', 'proveedor_id' => 1], ['id' => 2, 'hora' => '14:00', 'equipo' => 'flat', 'proveedor_id' => 1], ['id' => 3, 'hora' => '20:00', 'equipo' => 'bup', 'proveedor_id' => 1]];
        $df = PlanCamiones::diferencias($hoy, $plan);

        $this->assertSame('igual', $df['estado'][1]['t']);
        $this->assertSame('nuevo', $df['estado'][3]['t']);
        $this->assertSame('13:00', $df['estado'][2]['antes']['hora']);
        $this->assertSame('18:00', $df['cancelados'][0]['hora']);
    }

    /** Pedir, enviar y cambiar: el cambio del mismo dia exige motivo y un dia pasado no se envia. */
    public function test_envio_y_cambio_exigen_motivo(): void
    {
        $s = app(ServicioPrograma::class);
        $p = $this->proveedor();
        $hoy = ServicioPrograma::hoy();
        $s->agregar($hoy, '07:00', 'bup', $p->id);

        $r = $s->enviar($hoy, null, 'Operador');
        $this->assertStringContainsString('07:00', $r['texto']);

        $s->agregar($hoy, '15:00', 'flat', $p->id);
        try {
            $s->enviar($hoy, null, 'Operador');
            $this->fail('debia exigir motivo');
        } catch (OperacionNoPermitida $e) {
            $this->assertStringContainsString('motivo', $e->getMessage());
        }
        $r2 = $s->enviar($hoy, 'Llega carga extra', 'Operador');
        $this->assertStringContainsString('NUEVO', $r2['texto']);

        $this->expectException(OperacionNoPermitida::class);
        $s->agregar(Carbon::parse($hoy)->subDay()->toDateString(), '07:00', 'bup', $p->id);
    }

    /** Aviso de camion que no llego: sale una sola vez; con la llegada registrada ya no sale. */
    public function test_avisos_no_se_repiten(): void
    {
        $s = app(ServicioPrograma::class);
        $p = $this->proveedor();
        $hoy = ServicioPrograma::hoy();
        $camion = $s->agregar($hoy, '07:00', 'bup', $p->id);
        $tarde = Carbon::parse("$hoy 08:00", ServicioPrograma::ZONA);

        $this->assertSame(0, $s->avisos(Carbon::parse("$hoy 07:10", ServicioPrograma::ZONA)), 'todavia dentro del margen');
        $this->assertSame(1, $s->avisos($tarde));
        $this->assertSame(0, $s->avisos($tarde), 'no repite');
        $this->assertSame(1, Aviso::where('tipo', 'no_llego')->where('camion_dia_id', $camion->id)->count());

        $otro = $s->agregar($hoy, '06:00', 'loose', $p->id);
        Llegada::create(['dia' => $hoy, 'hora' => '06:05', 'proveedor_id' => $p->id, 'camion_dia_id' => $otro->id, 'origen' => 'manual', 'estado_id' => Estado::idDe('trp_llegada', 'registrada')]);
        $this->assertSame(0, $s->avisos($tarde), 'el camion con llegada no genera aviso');
    }

    /** La pantalla carga para un operador y permite pedir un camion por la web. */
    public function test_la_pantalla_carga_y_pide_un_camion(): void
    {
        $op = $this->crearUsuario('operador');
        $p = $this->proveedor();
        $this->actingAs($op)->get(route('transporte.programa.index'))->assertOk()->assertSee('Programa de camiones');
        $this->actingAs($op)->post(route('transporte.programa.agregar'), ['dia' => ServicioPrograma::hoy(), 'hora' => '09:30', 'equipo' => 'loose', 'proveedor_id' => $p->id])->assertRedirect();
        $this->actingAs($op)->get(route('transporte.programa.index'))->assertSee('09:30');
    }
}
