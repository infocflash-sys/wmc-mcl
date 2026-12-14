<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Modulo;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Estados\HistorialEstado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use App\Nucleo\Excepciones\TransicionNoPermitida;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Maquina de estados explicita: transiciones declaradas en datos, validadas en la aplicacion
 * Y en la base, con historial inmutable de cada cambio.
 */
class MaquinaDeEstadosTest extends TestCase
{
    public function test_transicion_permitida_se_aplica_y_queda_en_el_historial(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin);
        $modulo = Modulo::where('codigo', 'aereo')->firstOrFail();          // nace 'planificado'

        $modulo->cambiarEstado('activo', 'Fase 1 terminada');

        $this->assertTrue($modulo->fresh()->estaEn('activo'));
        $fila = $modulo->historialEstados()->first();                        // la mas reciente
        $this->assertSame(Estado::idDe('modulo', 'planificado'), (int) $fila->estado_anterior_id);
        $this->assertSame(Estado::idDe('modulo', 'activo'), (int) $fila->estado_nuevo_id);
        $this->assertSame('Fase 1 terminada', $fila->motivo);
        $this->assertSame($admin->id, (int) $fila->usuario_id);
    }

    public function test_transicion_no_declarada_se_rechaza_en_la_aplicacion(): void
    {
        $modulo = Modulo::where('codigo', 'aereo')->firstOrFail();           // planificado -> inactivo NO esta permitido

        $this->expectException(TransicionNoPermitida::class);
        $modulo->cambiarEstado('inactivo', 'intento invalido');
    }

    public function test_transicion_no_declarada_tambien_la_frena_la_base_con_sql_directo(): void
    {
        $modulo = Modulo::where('codigo', 'aereo')->firstOrFail();

        $mensaje = $this->intentarSql(fn () => DB::table('modulos')->where('id', $modulo->id)
            ->update(['estado_id' => Estado::idDe('modulo', 'inactivo')]));

        $this->assertNotNull($mensaje, 'La base permitio una transicion no declarada.');
        $this->assertStringContainsString('Transicion de estado no permitida', $mensaje);
        $this->assertTrue($modulo->fresh()->estaEn('planificado'));
    }

    public function test_el_cambio_exige_motivo_cuando_la_regla_lo_pide(): void
    {
        $modulo = Modulo::where('codigo', 'aereo')->firstOrFail();

        $this->expectException(TransicionNoPermitida::class);
        $modulo->cambiarEstado('activo');                                    // sin motivo
    }

    public function test_no_se_puede_cambiar_estado_id_sin_pasar_por_cambiarEstado(): void
    {
        $modulo = Modulo::where('codigo', 'aereo')->firstOrFail();

        $this->expectException(OperacionNoPermitida::class);
        $modulo->estado_id = Estado::idDe('modulo', 'activo');
        $modulo->save();
    }

    public function test_al_crear_un_elemento_se_escribe_la_fila_inicial_del_historial(): void
    {
        $usuario = $this->crearUsuario();

        $fila = $usuario->historialEstados()->first();

        $this->assertNotNull($fila);
        $this->assertNull($fila->estado_anterior_id);                        // alta: no habia estado previo
        $this->assertSame($usuario->estado_id, (int) $fila->estado_nuevo_id);
    }

    public function test_el_historial_es_inmutable(): void
    {
        $usuario = $this->crearUsuario();
        $fila = $usuario->historialEstados()->firstOrFail();

        try { $fila->update(['motivo' => 'x']); $this->fail('Permitio modificar el historial'); } catch (OperacionNoPermitida) { $this->assertTrue(true); }
        try { $fila->delete(); $this->fail('Permitio borrar el historial'); } catch (OperacionNoPermitida) { $this->assertTrue(true); }

        foreach ([
            fn () => DB::table('historial_estados')->where('id', $fila->id)->update(['motivo' => 'x']),
            fn () => DB::table('historial_estados')->where('id', $fila->id)->delete(),
            fn () => DB::statement('TRUNCATE TABLE historial_estados CASCADE'),
        ] as $intento) {
            $this->assertNotNull($this->intentarSql($intento), 'La base permitio alterar el historial');
        }
    }

    public function test_el_catalogo_de_transiciones_es_coherente(): void
    {
        // Cada transicion debe unir dos estados de la MISMA entidad que declara.
        $incoherentes = DB::table('estado_transiciones as t')
            ->join('estados as o', 'o.id', '=', 't.estado_origen_id')
            ->join('estados as d', 'd.id', '=', 't.estado_destino_id')
            ->whereColumn('o.entidad', '!=', 't.entidad')
            ->orWhereColumn('d.entidad', '!=', 't.entidad')
            ->count();

        $this->assertSame(0, $incoherentes);
        $this->assertGreaterThan(0, DB::table('estado_transiciones')->count());
    }
}
