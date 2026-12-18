<?php

namespace Tests\Feature;

use App\Modulos\Maestros\Modelos\Cliente;
use App\Modulos\Maestros\Modelos\ClienteParte;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** MAESTROS: embarcadores y consignatarios de un cliente se ven en su ficha y solo se inactivan (nunca se borran). */
class MaestrosPartesTest extends TestCase
{
    public function test_la_ficha_muestra_las_partes_del_cliente_y_se_inactivan_sin_borrar(): void
    {
        $c = Cliente::create(['codigo' => 'PAR', 'nombre' => 'Cliente PAR', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $p = ClienteParte::create(['cliente_id' => $c->id, 'tipo' => 'consignee', 'nombre' => 'CAINIAO EXPRESS LTDA', 'direccion' => 'Campinas SP', 'circuito' => 'aereo', 'estado_id' => Estado::idDe('cliente_parte', 'activo')]);
        $this->actingAs($this->crearUsuario('gerente'))->get(route('clientes.show', $c->id))->assertOk()->assertSee('CAINIAO EXPRESS LTDA')->assertSee('Consignatario');
        $p->cambiarEstado('inactivo', 'ya no opera');
        $this->assertSame('inactivo', $p->fresh()->estado->codigo);
        $this->expectException(\Illuminate\Database\QueryException::class);
        \Illuminate\Support\Facades\DB::table('cliente_partes')->where('id', $p->id)->delete();   // el trigger lo rechaza
    }
}
