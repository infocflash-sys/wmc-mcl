<?php

namespace Tests\Feature;

use App\Modulos\Almacen\Modelos\Despacho;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** ALMACEN, despachos en contenedor: reserva con recibos, salida con contenedor y sello, cancelacion que libera recibos, y permisos. */
class AlmacenDespachosTest extends TestCase
{
    /** Crea un recibo disponible con totales. */
    private function recibo(string $numero, Cliente $c): Recibo
    {
        return Recibo::create(['numero' => $numero, 'cliente_id' => $c->id, 'tipo_carga' => 'LOC', 'total_cantidad' => 2, 'total_cbm' => 1.5, 'total_peso_kg' => 100, 'estado_id' => Estado::idDe('alm_recibo', 'recibido')]);
    }

    public function test_reserva_salida_y_cancelacion(): void
    {
        $admin = $this->crearUsuario('administrador');
        $c = Cliente::create(['codigo' => 'DSPT', 'nombre' => 'Cliente despacho', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $r1 = $this->recibo('WR-D-1', $c);
        $r2 = $this->recibo('WR-D-2', $c);

        $this->actingAs($admin)->post(route('almacen.despachos.store'), ['booking_numero' => 'BK-1', 'recibos' => []])->assertSessionHasErrors('recibos');
        $this->actingAs($admin)->post(route('almacen.despachos.store'), ['booking_numero' => 'BK-1', 'contenedor_tamano' => '40', 'recibos' => [$r1->id, $r2->id]])->assertSessionHas('ok');
        $d = Despacho::where('booking_numero', 'BK-1')->firstOrFail();
        $this->assertSame('3.0000', $d->total_cbm);
        $this->assertTrue($r1->fresh()->estaEn('reservado'));
        $this->actingAs($admin)->post(route('almacen.despachos.store'), ['booking_numero' => 'BK-2', 'recibos' => [$r1->id]])->assertSessionHas('error');   // ya reservado
        $this->actingAs($admin)->get(route('almacen.despachos.show', $d->id))->assertOk()->assertSee('WR-D-1');

        $this->actingAs($admin)->post(route('almacen.despachos.salida', $d->id), ['contenedor_numero' => 'ABCU1234567'])->assertSessionHasErrors('sello_numero');
        $this->actingAs($admin)->post(route('almacen.despachos.salida', $d->id), ['contenedor_numero' => 'abcu1234567', 'sello_numero' => 'S-9'])->assertSessionHas('ok');
        $this->assertTrue($d->fresh()->estaEn('salido'));
        $this->assertTrue($r2->fresh()->estaEn('despachado'));
        $this->actingAs($admin)->post(route('almacen.despachos.cancelar', $d->id), ['motivo' => 'Ya salio del puerto'])->assertSessionHas('error');

        $r3 = $this->recibo('WR-D-3', $c);
        $this->actingAs($admin)->post(route('almacen.despachos.store'), ['booking_numero' => 'BK-3', 'recibos' => [$r3->id]]);
        $d3 = Despacho::where('booking_numero', 'BK-3')->firstOrFail();
        $this->actingAs($admin)->post(route('almacen.despachos.cancelar', $d3->id), [])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('almacen.despachos.cancelar', $d3->id), ['motivo' => 'Booking caido'])->assertSessionHas('ok');
        $this->assertTrue($d3->fresh()->estaEn('cancelado'));
        $this->assertTrue($r3->fresh()->estaEn('recibido'));                              // el recibo vuelve a estar disponible
        $this->actingAs($this->crearUsuario('gerente'))->post(route('almacen.despachos.store'), [])->assertForbidden();
    }
}
