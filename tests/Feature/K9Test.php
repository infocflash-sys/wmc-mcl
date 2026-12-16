<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\K9Bloque;
use App\Modulos\Aereo\Modelos\K9Dia;
use Tests\TestCase;

/** SERVICIO K9: alta de franjas (crea el dia), solape, adhoc con motivo, quitar por motivo, pantallas y permisos. */
class K9Test extends TestCase
{
    public function test_franjas_solape_adhoc_y_quitar_con_motivo(): void
    {
        $admin = $this->crearUsuario('administrador');
        $f = ['fecha' => '2026-12-20', 'hora_inicio' => '10:00', 'hora_fin' => '13:00', 'tarifa' => 'regular'];
        $this->actingAs($admin)->post(route('aereo.k9.bloque'), $f)->assertSessionHas('ok');
        $this->assertSame(1, K9Dia::where('fecha', '2026-12-20')->count());
        $this->actingAs($admin)->post(route('aereo.k9.bloque'), ['hora_inicio' => '12:00', 'hora_fin' => '14:00'] + $f)->assertSessionHas('error');            // solapa
        $this->actingAs($admin)->post(route('aereo.k9.bloque'), ['hora_inicio' => '14:00', 'hora_fin' => '13:00'] + $f)->assertSessionHasErrors('hora_fin');      // fin antes del inicio
        $this->actingAs($admin)->post(route('aereo.k9.bloque'), ['hora_inicio' => '15:00', 'hora_fin' => '18:00', 'tarifa' => 'adhoc'] + $f)->assertSessionHasErrors('motivo');   // adhoc sin motivo
        $this->actingAs($admin)->post(route('aereo.k9.bloque'), ['hora_inicio' => '15:00', 'hora_fin' => '18:00', 'tarifa' => 'adhoc', 'motivo' => 'Carga urgente', 'autoriza' => 'Ops'] + $f)->assertSessionHas('ok');

        $b = K9Bloque::orderBy('id')->first();
        $this->actingAs($admin)->post(route('aereo.k9.quitar', $b->id), [])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('aereo.k9.quitar', $b->id), ['motivo' => 'Se canceló el día anterior'])->assertSessionHas('ok');
        $this->assertTrue($b->fresh()->estaEn('inactivo'));
        $this->actingAs($admin)->get(route('aereo.k9.index', ['mes' => '2026-12']))->assertOk()->assertSee('20/12/2026')->assertSee('adhoc');
        $this->actingAs($admin)->get(route('aereo.k9.facturas'))->assertOk();
        $this->actingAs($this->crearUsuario('gerente'))->post(route('aereo.k9.bloque'), $f)->assertForbidden();
    }
}
