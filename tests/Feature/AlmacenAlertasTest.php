<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Modulos\Almacen\Modelos\Alerta;
use App\Modulos\Almacen\Modelos\AlertaRegla;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** ALMACEN, alertas de almacenaje: registro visible, reglas editables solo con permiso y aislamiento por cliente. */
class AlmacenAlertasTest extends TestCase
{
    /** Cliente con un recibo y una alerta registrada. */
    private function alerta(string $codigo): Alerta
    {
        $c = Cliente::create(['codigo' => $codigo, 'nombre' => 'Cliente ' . $codigo, 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $r = Recibo::create(['numero' => 'WR-' . $codigo, 'cliente_id' => $c->id, 'tipo_carga' => 'LOC', 'estado_id' => Estado::idDe('alm_recibo', 'recibido')]);

        return Alerta::create(['recibo_id' => $r->id, 'cliente_id' => $c->id, 'pais' => 'COL', 'po_numero' => 'PO-1', 'tramos_enviados' => '12', 'cantidad_envios' => 1, 'estado_id' => Estado::idDe('alm_alerta', 'registrada')]);
    }

    public function test_se_ven_alertas_y_reglas_y_solo_el_gerente_las_cambia(): void
    {
        $a = $this->alerta('ALA');
        $regla = AlertaRegla::create(['cliente_id' => $a->cliente_id, 'dias_bond' => '5', 'dias_loc' => '12', 'habilitada' => true, 'estado_id' => Estado::idDe('alm_alerta_regla', 'activa')]);
        $this->actingAs($this->crearUsuario('operador'))->get(route('almacen.alertas.index', ['q' => 'WR-ALA']))->assertOk()->assertSee('WR-ALA')->assertSee('Envío automático no activo');
        $this->actingAs($this->crearUsuario('operador'))->post(route('almacen.alertas.regla', $regla->id), ['dias_loc' => '10'])->assertForbidden();
        $g = $this->crearUsuario('gerente');
        $this->actingAs($g)->post(route('almacen.alertas.regla', $regla->id), ['dias_bond' => '5,10', 'dias_loc' => '12', 'hora_envio' => 9, 'habilitada' => 1])->assertSessionHasNoErrors();
        $this->assertSame('5,10', $regla->fresh()->dias_bond);
        $this->actingAs($g)->post(route('almacen.alertas.regla', $regla->id), ['dias_loc' => 'abc'])->assertSessionHasErrors('dias_loc');
    }

    public function test_el_cliente_externo_solo_ve_sus_alertas(): void
    {
        $a = $this->alerta('ALB');
        $b = $this->alerta('ALC');
        $u = Usuario::create(['nombre' => 'Ext', 'email' => 'alb@cliente.test', 'clave' => 'clave-de-prueba-1', 'cliente_id' => $a->cliente_id, 'estado_id' => Estado::idDe('usuario', 'activo')]);
        $u->asignarRol(Rol::where('codigo', 'cliente')->firstOrFail());
        $this->actingAs($u);
        $this->assertSame([$a->id], Alerta::pluck('id')->all());
        $this->assertNull(Alerta::find($b->id));
    }
}
