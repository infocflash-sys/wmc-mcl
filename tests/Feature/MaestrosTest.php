<?php

namespace Tests\Feature;

use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use Tests\TestCase;

/** Maestros: clientes, aerolineas y aeropuertos (alta, validacion, permisos y cambio de estado). */
class MaestrosTest extends TestCase
{
    public function test_el_administrador_crea_un_cliente_y_queda_auditado_e_historiado(): void
    {
        $admin = $this->crearUsuario('administrador');

        $this->actingAs($admin)->post('/maestros/clientes', [
            'codigo' => 'express_line',                // se normaliza a mayusculas
            'nombre' => 'Express Line',
            'plazo_pago_dias' => 15,
            'moneda' => 'usd',
        ])->assertRedirect(route('clientes.index'));

        $cliente = Cliente::where('codigo', 'EXPRESS_LINE')->firstOrFail();
        $this->assertSame('USD', $cliente->moneda);
        $this->assertTrue($cliente->estaEn('activo'));
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'crear', 'entidad' => 'clientes', 'entidad_id' => $cliente->id]);
        $this->assertNull($cliente->historialEstados()->first()->estado_anterior_id);   // alta
    }

    public function test_el_codigo_de_cliente_es_unico_y_el_formato_se_valida(): void
    {
        $admin = $this->crearUsuario('administrador');
        $datos = ['codigo' => 'IVI', 'nombre' => 'IVI', 'plazo_pago_dias' => 15, 'moneda' => 'USD'];

        $this->actingAs($admin)->post('/maestros/clientes', $datos)->assertRedirect();
        $this->actingAs($admin)->post('/maestros/clientes', $datos)->assertSessionHasErrors('codigo');
        $this->actingAs($admin)->post('/maestros/clientes', [...$datos, 'codigo' => 'mal codigo!'])->assertSessionHasErrors('codigo');
    }

    public function test_aeropuerto_exige_zona_horaria_valida(): void
    {
        $admin = $this->crearUsuario('administrador');
        $datos = ['codigo_iata' => 'mad', 'nombre' => 'Barajas', 'zona_horaria' => 'Marte/Olimpo'];

        $this->actingAs($admin)->post('/maestros/aeropuertos', $datos)->assertSessionHasErrors('zona_horaria');
        $this->actingAs($admin)->post('/maestros/aeropuertos', [...$datos, 'zona_horaria' => 'Europe/Madrid'])->assertRedirect();

        $this->assertSame('MAD', Aeropuerto::where('nombre', 'Barajas')->firstOrFail()->codigo_iata);
    }

    public function test_aerolinea_valida_el_prefijo_de_guia(): void
    {
        $admin = $this->crearUsuario('administrador');
        $datos = ['codigo_iata' => 'AV', 'nombre' => 'Avianca'];

        $this->actingAs($admin)->post('/maestros/aerolineas', [...$datos, 'prefijo_awb' => '12'])->assertSessionHasErrors('prefijo_awb');
        $this->actingAs($admin)->post('/maestros/aerolineas', [...$datos, 'prefijo_awb' => '134'])->assertRedirect();

        $this->assertSame('134', Aerolinea::where('codigo_iata', 'AV')->firstOrFail()->prefijo_awb);
    }

    public function test_permisos_por_rol_en_maestros(): void
    {
        $gerente = $this->crearUsuario('gerente');
        $operador = $this->crearUsuario('operador');

        // El gerente consulta pero no crea.
        $this->actingAs($gerente)->get('/maestros/clientes')->assertOk();
        $this->actingAs($gerente)->get('/maestros/clientes/nuevo')->assertForbidden();
        // El operador consulta aeropuertos pero no los modifica.
        $this->actingAs($operador)->get('/maestros/aeropuertos')->assertOk();
        $this->actingAs($operador)->post('/maestros/aeropuertos', [])->assertForbidden();
    }

    public function test_cambio_de_estado_con_motivo_y_sin_ruta_de_borrado(): void
    {
        $admin = $this->crearUsuario('administrador');
        $cliente = Cliente::create(['codigo' => 'X1', 'nombre' => 'X1', 'estado_id' => \App\Nucleo\Estados\Estado::idDe('cliente', 'activo')]);

        $this->actingAs($admin)->post("/maestros/clientes/{$cliente->id}/estado", ['estado' => 'inactivo'])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post("/maestros/clientes/{$cliente->id}/estado", ['estado' => 'inactivo', 'motivo' => 'Dejo de operar'])->assertRedirect();

        $this->assertTrue($cliente->fresh()->estaEn('inactivo'));
        $this->assertSame('Dejo de operar', $cliente->historialEstados()->first()->motivo);

        $codigo = $this->actingAs($admin)->delete("/maestros/clientes/{$cliente->id}")->getStatusCode();
        $this->assertContains($codigo, [404, 405]);
        $this->assertDatabaseHas('clientes', ['id' => $cliente->id]);
    }

    public function test_los_aeropuertos_de_referencia_estan_sembrados_con_zona_horaria(): void
    {
        $mia = Aeropuerto::where('codigo_iata', 'MIA')->firstOrFail();

        $this->assertSame('America/New_York', $mia->zona_horaria);
        $this->assertTrue($mia->estaEn('activo'));
    }
}
