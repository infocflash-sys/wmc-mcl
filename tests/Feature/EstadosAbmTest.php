<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Rol;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\TransicionNoPermitida;
use Database\Seeders\TransicionesSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** ABM de estados y transiciones: se administra desde pantalla, sin borrar y sin dejar el sistema trabado. */
class EstadosAbmTest extends TestCase
{
    private function crearEstado(string $codigo = 'archivado', bool $final = false): Estado
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('estados.store', 'rol'), ['codigo' => $codigo, 'nombre' => ucfirst($codigo), 'es_final' => $final ? 1 : 0])->assertSessionHasNoErrors();

        return Estado::where('entidad', 'rol')->where('codigo', $codigo)->firstOrFail();
    }

    private function id(string $entidad, string $codigo): int
    {
        return Estado::idDe($entidad, $codigo);
    }

    public function test_las_pantallas_cargan_y_exigen_permiso(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->get(route('estados.index'))->assertOk()->assertSee('rol');
        $this->actingAs($admin)->get(route('estados.show', 'rol'))->assertOk()->assertSee('Transiciones permitidas');
        $this->actingAs($admin)->get(route('estados.show', 'no_existe'))->assertNotFound();

        $gerente = $this->crearUsuario('gerente');
        $this->actingAs($gerente)->get(route('estados.index'))->assertForbidden();
    }

    public function test_un_estado_nuevo_se_une_al_circuito_y_se_hace_cumplir_en_app_y_en_la_base(): void
    {
        $archivado = $this->crearEstado();
        $admin = $this->crearUsuario('administrador');
        $rol = Rol::create(['codigo' => 'prueba', 'nombre' => 'Prueba', 'estado_id' => $this->id('rol', 'activo')]);

        // Sin transicion declarada no se puede pasar.
        $this->assertThrows(fn () => $rol->cambiarEstado('archivado', 'x'), TransicionNoPermitida::class);

        $this->actingAs($admin)->post(route('estados.transiciones.store', 'rol'), ['origen_id' => $this->id('rol', 'activo'), 'destino_id' => $archivado->id, 'requiere_motivo' => 1])
            ->assertSessionHasNoErrors();
        $rol->cambiarEstado('archivado', 'ahora si');                    // habilitada: pasa
        $this->assertTrue($rol->refresh()->estaEn('archivado'));
    }

    public function test_desactivar_una_transicion_la_frena_la_aplicacion_y_tambien_la_base(): void
    {
        $archivado = $this->crearEstado();
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('estados.transiciones.store', 'rol'), ['origen_id' => $this->id('rol', 'activo'), 'destino_id' => $archivado->id, 'requiere_motivo' => 0]);
        $t = DB::table('estado_transiciones')->where('estado_destino_id', $archivado->id)->first();

        $this->actingAs($admin)->post(route('estados.transiciones.update', ['rol', $t->id]), ['accion' => 'desactivar', 'motivo' => 'ya no se usa'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('estado_transiciones', ['id' => $t->id, 'activa' => 0]);
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'transicion_desactivar']);

        $rol = Rol::create(['codigo' => 'prueba', 'nombre' => 'Prueba', 'estado_id' => $this->id('rol', 'activo')]);
        $this->assertThrows(fn () => $rol->cambiarEstado('archivado', 'x'), TransicionNoPermitida::class);
        // SQL directo: el trigger tambien ignora la transicion inactiva.
        $error = $this->intentarSql(fn () => DB::table('roles')->where('id', $rol->id)->update(['estado_id' => $archivado->id]));
        $this->assertStringContainsString('Transicion de estado no permitida', (string) $error);
    }

    public function test_los_estados_de_sistema_no_se_desactivan_pero_si_se_renombran(): void
    {
        $admin = $this->crearUsuario('administrador');
        $activo = Estado::where('entidad', 'rol')->where('codigo', 'activo')->first();

        $this->actingAs($admin)->post(route('estados.activo', ['rol', $activo->id]), ['activo' => 0, 'motivo' => 'x'])->assertSessionHasErrors('activo');
        $this->assertTrue($activo->refresh()->activo);

        $this->actingAs($admin)->put(route('estados.update', ['rol', $activo->id]), ['nombre' => 'Habilitado'])->assertSessionHasNoErrors();
        $this->assertSame('Habilitado', $activo->refresh()->nombre);
        $this->assertSame('activo', $activo->codigo);
    }

    public function test_no_se_desactiva_un_estado_con_elementos_ni_con_transiciones_activas(): void
    {
        $archivado = $this->crearEstado();
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('estados.transiciones.store', 'rol'), ['origen_id' => $this->id('rol', 'activo'), 'destino_id' => $archivado->id]);

        $this->actingAs($admin)->post(route('estados.activo', ['rol', $archivado->id]), ['activo' => 0, 'motivo' => 'x'])->assertSessionHasErrors('activo');   // transicion activa

        $t = DB::table('estado_transiciones')->where('estado_destino_id', $archivado->id)->first();
        $this->actingAs($admin)->post(route('estados.transiciones.update', ['rol', $t->id]), ['accion' => 'desactivar', 'motivo' => 'x']);
        $this->actingAs($admin)->post(route('estados.activo', ['rol', $archivado->id]), ['activo' => 0, 'motivo' => 'limpieza'])->assertSessionHasNoErrors();
        $this->assertFalse($archivado->refresh()->activo);

        // Con un elemento adentro no se puede.
        $this->actingAs($admin)->post(route('estados.activo', ['rol', $archivado->id]), ['activo' => 1, 'motivo' => 'vuelve']);
        $this->actingAs($admin)->post(route('estados.transiciones.store', 'rol'), ['origen_id' => $this->id('rol', 'activo'), 'destino_id' => $archivado->id]);
        $rol = Rol::create(['codigo' => 'prueba', 'nombre' => 'Prueba', 'estado_id' => $this->id('rol', 'activo')]);
        $rol->cambiarEstado('archivado', 'x');
        $this->actingAs($admin)->post(route('estados.activo', ['rol', $archivado->id]), ['activo' => 0, 'motivo' => 'x'])->assertSessionHasErrors('activo');
    }

    public function test_no_se_deja_una_entidad_ni_un_estado_ocupado_sin_salida(): void
    {
        $admin = $this->crearUsuario('administrador');
        // 'asignacion': activo<->inactivo; hay filas vigentes (el admin tiene su rol): activo->inactivo es la unica salida de "Vigente".
        $t = DB::table('estado_transiciones')->where('entidad', 'asignacion')->where('estado_origen_id', $this->id('asignacion', 'activo'))->first();
        $this->actingAs($admin)->post(route('estados.transiciones.update', ['asignacion', $t->id]), ['accion' => 'desactivar', 'motivo' => 'x'])->assertSessionHasErrors('accion');
        $this->assertDatabaseHas('estado_transiciones', ['id' => $t->id, 'activa' => 1]);
    }

    public function test_desde_un_estado_final_no_salen_transiciones_y_una_entidad_libre_no_se_toca(): void
    {
        $final = $this->crearEstado('cerrado_def', final: true);
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('estados.transiciones.store', 'rol'), ['origen_id' => $final->id, 'destino_id' => $this->id('rol', 'activo')])->assertSessionHasErrors('origen_id');

        Estado::create(['entidad' => 'entidad_libre', 'codigo' => 'a', 'nombre' => 'A']);
        $b = Estado::create(['entidad' => 'entidad_libre', 'codigo' => 'b', 'nombre' => 'B']);
        $a = Estado::where('entidad', 'entidad_libre')->where('codigo', 'a')->first();
        $this->actingAs($admin)->post(route('estados.transiciones.store', 'entidad_libre'), ['origen_id' => $a->id, 'destino_id' => $b->id])->assertSessionHasErrors('origen_id');
        $this->assertSame(0, DB::table('estado_transiciones')->where('entidad', 'entidad_libre')->count());
    }

    public function test_validaciones_de_codigo_y_los_seeders_no_pisan_lo_editado(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('estados.store', 'rol'), ['codigo' => 'Mal Codigo', 'nombre' => 'X'])->assertSessionHasErrors('codigo');
        $this->actingAs($admin)->post(route('estados.store', 'rol'), ['codigo' => 'activo', 'nombre' => 'Repetido'])->assertSessionHasErrors('codigo');

        // El admin hace opcional el motivo de una transicion y vuelve a correr el seeder: se respeta.
        $t = DB::table('estado_transiciones')->where('entidad', 'rol')->where('estado_origen_id', $this->id('rol', 'activo'))->first();
        $this->actingAs($admin)->post(route('estados.transiciones.update', ['rol', $t->id]), ['accion' => 'motivo_si', 'motivo' => 'x']);
        $this->actingAs($admin)->post(route('estados.transiciones.update', ['rol', $t->id]), ['accion' => 'motivo_no', 'motivo' => 'x']);
        $this->seed(TransicionesSeeder::class);
        $this->assertDatabaseHas('estado_transiciones', ['id' => $t->id, 'requiere_motivo' => 0]);
    }
}
