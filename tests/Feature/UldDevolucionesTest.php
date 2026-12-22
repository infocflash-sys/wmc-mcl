<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\UldDevolucion;
use App\Modulos\Aereo\Modelos\UldEntradaManual;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** DEVOLUCION DE ULD: alta con lista (sin repetidas), ficha, anulacion con motivo y permisos. */
class UldDevolucionesTest extends TestCase
{
    public function test_registrar_ver_y_anular_con_motivo(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('aereo.uld_devoluciones.store'), ['devuelta_en' => '2026-12-10 10:00', 'recibido_por' => 'WFS', 'total_declarado' => 3, 'ulds' => "PMC111AV\npmc222av, PMC111AV."])->assertSessionHas('ok');
        $d = UldDevolucion::latest('id')->firstOrFail();
        $this->assertSame(2, $d->ulds()->count());                                    // sin repetidas, normalizadas
        $this->actingAs($admin)->get(route('aereo.uld_devoluciones.show', $d->id))->assertOk()->assertSee('PMC222AV');
        $this->actingAs($admin)->get(route('aereo.uld_devoluciones.index'))->assertOk();
        $this->actingAs($admin)->post(route('aereo.uld_devoluciones.anular', $d->id), [])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('aereo.uld_devoluciones.anular', $d->id), ['motivo' => 'Cargada dos veces'])->assertSessionHas('ok');
        $this->assertTrue($d->fresh()->estaEn('anulada'));
        $this->actingAs($this->crearUsuario('gerente'))->post(route('aereo.uld_devoluciones.store'), [])->assertForbidden();
    }

    /** Una ULD cargada a mano aparece en la ficha de su devolucion con la aerolinea duena, el cliente y el AWB. */
    public function test_entrada_manual_se_ve_en_la_ficha(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('aereo.uld_devoluciones.store'), ['devuelta_en' => '2026-12-10 10:00', 'ulds' => 'PMC333AV']);
        $linea = UldDevolucion::latest('id')->firstOrFail()->ulds()->firstOrFail();
        UldEntradaManual::create(['uld_numero' => 'PMC333AV', 'aerolinea' => 'ATLAS', 'cliente_nombre' => 'MERFLEX', 'awb' => '369-10896642', 'devolucion_uld_id' => $linea->id, 'estado_id' => Estado::idDe('uld_entrada_manual', 'vigente')]);
        $this->actingAs($admin)->get(route('aereo.uld_devoluciones.show', $linea->devolucion_id))->assertOk()->assertSee('cargada a mano')->assertSee('ATLAS')->assertSee('369-10896642');
    }
}
