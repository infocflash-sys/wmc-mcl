<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Permiso;
use App\Modulos\Administracion\Modelos\Rol;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** ABM de roles y permisos: sin borrado, con proteccion del rol de sistema y contra escalada de privilegios. */
class RolesAbmTest extends TestCase
{
    private function permisosVigentes(Rol $rol): array
    {
        return $rol->permisos()->wherePivot('estado_id', Estado::idDe('asignacion', 'activo'))->pluck('permisos.codigo')->all();
    }

    public function test_el_admin_crea_un_rol_y_le_asigna_permisos(): void
    {
        $admin = $this->crearUsuario('administrador');

        $this->actingAs($admin)->post(route('roles.store'), ['codigo' => 'supervisor', 'nombre' => 'Supervisor', 'descripcion' => 'Supervisa', 'ambito' => 'interno'])
            ->assertRedirect();
        $rol = Rol::where('codigo', 'supervisor')->firstOrFail();
        $this->assertTrue($rol->estaEn('activo'));

        $this->actingAs($admin)->post(route('roles.permisos', $rol), ['permisos' => ['administracion.usuarios.ver', 'aereo.vuelos.ver']])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['administracion.usuarios.ver', 'aereo.vuelos.ver'], $this->permisosVigentes($rol));

        // Quitar uno: la fila no se borra, queda inactiva y auditada.
        $this->actingAs($admin)->post(route('roles.permisos', $rol), ['permisos' => ['aereo.vuelos.ver']]);
        $this->assertSame(['aereo.vuelos.ver'], $this->permisosVigentes($rol));
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'retirar_permiso']);
        $this->assertDatabaseHas('rol_permiso', ['rol_id' => $rol->id, 'estado_id' => Estado::idDe('asignacion', 'inactivo')]);
    }

    public function test_codigo_invalido_o_repetido_se_rechaza_y_no_se_cambia_despues(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('roles.store'), ['codigo' => 'Mal Codigo!', 'nombre' => 'X', 'ambito' => 'interno'])->assertSessionHasErrors('codigo');
        $this->actingAs($admin)->post(route('roles.store'), ['codigo' => 'operador', 'nombre' => 'X', 'ambito' => 'interno'])->assertSessionHasErrors('codigo');

        $rol = Rol::where('codigo', 'operador')->first();
        $this->actingAs($admin)->put(route('roles.update', $rol), ['nombre' => 'Operador nuevo', 'codigo' => 'otro'])->assertSessionHasNoErrors();
        $rol->refresh();
        $this->assertSame('operador', $rol->codigo);       // el codigo no cambia
        $this->assertSame('Operador nuevo', $rol->nombre);
    }

    public function test_el_rol_administrador_esta_protegido(): void
    {
        $admin = $this->crearUsuario('administrador');
        $rolAdmin = Rol::where('codigo', 'administrador')->first();
        $antes = $this->permisosVigentes($rolAdmin);

        $this->actingAs($admin)->post(route('roles.permisos', $rolAdmin), ['permisos' => []])->assertSessionHasErrors('permisos');
        $this->assertSame($antes, $this->permisosVigentes($rolAdmin));

        $this->actingAs($admin)->post(route('roles.estado', $rolAdmin), ['estado' => 'inactivo', 'motivo' => 'x'])->assertSessionHasErrors('estado');
        $this->assertTrue($rolAdmin->refresh()->estaEn('activo'));
    }

    public function test_no_se_puede_otorgar_un_permiso_que_uno_no_tiene(): void
    {
        // Un rol "gestor" que puede asignar permisos pero solo tiene ver usuarios.
        $gestor = Rol::create(['codigo' => 'gestor', 'nombre' => 'Gestor', 'estado_id' => Estado::idDe('rol', 'activo')]);
        foreach (['administracion.roles.ver', 'administracion.roles.asignar_permisos', 'administracion.usuarios.ver'] as $c) {
            $gestor->otorgarPermiso(Permiso::where('codigo', $c)->first());
        }
        $u = $this->crearUsuario();
        $u->asignarRol($gestor);

        $objetivo = Rol::create(['codigo' => 'destino', 'nombre' => 'Destino', 'estado_id' => Estado::idDe('rol', 'activo')]);

        // Intenta darle un permiso de administracion que el no tiene: escalada de privilegios.
        $this->actingAs($u)->post(route('roles.permisos', $objetivo), ['permisos' => ['administracion.usuarios.crear']])->assertSessionHasErrors('permisos');
        $this->assertSame([], $this->permisosVigentes($objetivo));

        // Un permiso que si tiene, puede darlo.
        $this->actingAs($u)->post(route('roles.permisos', $objetivo), ['permisos' => ['administracion.usuarios.ver']])->assertSessionHasNoErrors();
        $this->assertSame(['administracion.usuarios.ver'], $this->permisosVigentes($objetivo));
    }

    public function test_no_puede_quitarse_la_capacidad_de_asignar_permisos_ni_desactivar_su_propio_rol(): void
    {
        $gestor = Rol::create(['codigo' => 'gestor', 'nombre' => 'Gestor', 'estado_id' => Estado::idDe('rol', 'activo')]);
        foreach (['administracion.roles.ver', 'administracion.roles.asignar_permisos', 'administracion.roles.cambiar_estado'] as $c) {
            $gestor->otorgarPermiso(Permiso::where('codigo', $c)->first());
        }
        $u = $this->crearUsuario();
        $u->asignarRol($gestor);

        $this->actingAs($u)->post(route('roles.permisos', $gestor), ['permisos' => ['administracion.roles.ver']])->assertSessionHasErrors('permisos');
        $this->actingAs($u)->post(route('roles.estado', $gestor), ['estado' => 'inactivo', 'motivo' => 'x'])->assertSessionHasErrors('estado');
        $this->assertTrue($gestor->refresh()->estaEn('activo'));
    }

    public function test_desactivar_un_rol_quita_sus_permisos_a_los_usuarios_y_exige_motivo(): void
    {
        $admin = $this->crearUsuario('administrador');
        $operador = $this->crearUsuario('operador');
        $this->assertTrue($operador->tienePermiso('aereo.vuelos.ver'));

        $rol = Rol::where('codigo', 'operador')->first();
        $this->actingAs($admin)->post(route('roles.estado', $rol), ['estado' => 'inactivo'])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('roles.estado', $rol), ['estado' => 'inactivo', 'motivo' => 'Reestructura'])->assertRedirect(route('roles.index'));

        $this->assertFalse($operador->fresh()->tienePermiso('aereo.vuelos.ver'));   // fresh(): instancia nueva, sin cache de permisos
        $this->assertDatabaseHas('historial_estados', ['entidad' => 'rol', 'entidad_id' => $rol->id]);
    }

    public function test_sin_permiso_no_hay_acceso_al_abm(): void
    {
        $gerente = $this->crearUsuario('gerente');
        $this->actingAs($gerente)->get(route('roles.index'))->assertForbidden();     // el gerente base no ve roles
        $this->actingAs($gerente)->get(route('roles.create'))->assertForbidden();
        $this->actingAs($gerente)->post(route('roles.store'), ['codigo' => 'abc', 'nombre' => 'X', 'ambito' => 'interno'])->assertForbidden();
    }

    public function test_las_pantallas_de_roles_cargan(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->get(route('roles.index'))->assertOk()->assertSee('Nuevo rol');
        $this->actingAs($admin)->get(route('roles.edit', Rol::where('codigo', 'operador')->first()))->assertOk()->assertSee('Permisos del rol');
    }
}
