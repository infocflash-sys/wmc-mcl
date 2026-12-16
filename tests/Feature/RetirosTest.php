<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Modulos\Aereo\Modelos\Retiro;
use App\Modulos\Aereo\Modelos\RetiroLinea;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * ORDENES DE RETIRO (PU): circuito por pantalla (alta, lineas, completar, reabrir con motivo, cancelar en cascada), reglas de
 * borrador, validacion del AWB, numeracion PU atomica, imposibilidad de borrar y permisos (un usuario cliente no entra).
 */
class RetirosTest extends TestCase
{
    /** Datos validos de cabecera. */
    private function cabecera(array $extra = []): array
    {
        return $extra + ['empresa_transporte' => 'GEO Transport', 'ubicacion_retiro' => 'WFS', 'ubicacion_entrega' => 'Bodega MCL, Doral'];
    }

    /** Linea valida (AWB con dígito verificador correcto). */
    private function linea(array $extra = []): array
    {
        return $extra + ['awb' => '134-12345675', 'pmc' => 'LOOSE', 'piezas' => 10, 'peso_kg' => 250.5];
    }

    public function test_circuito_completo_alta_lineas_completar_reabrir_y_cancelar(): void
    {
        $admin = $this->crearUsuario('administrador');
        $cliente = Cliente::create(['codigo' => 'EXL', 'nombre' => 'Express Line', 'estado_id' => Estado::idDe('cliente', 'activo')]);

        $this->actingAs($admin)->post(route('aereo.retiros.store'), $this->cabecera())->assertRedirect();
        $retiro = Retiro::firstOrFail();
        $this->assertSame('PU-0000001', $retiro->numero);
        $this->assertSame('borrador', $retiro->estado->codigo);

        // Sin lineas no se puede completar.
        $this->actingAs($admin)->post(route('aereo.retiros.accion', $retiro->id), ['accion' => 'completar'])->assertSessionHas('error');

        $this->actingAs($admin)->post(route('aereo.retiros.lineas.agregar', $retiro->id), $this->linea(['cliente_id' => $cliente->id]))->assertSessionHasNoErrors();
        $linea = RetiroLinea::firstOrFail();
        $this->assertSame('13412345675', $linea->awb_normalizado);
        $this->assertSame('Express Line', $linea->cliente_texto);

        $this->actingAs($admin)->post(route('aereo.retiros.accion', $retiro->id), ['accion' => 'completar'])->assertSessionHas('ok');
        $this->assertSame('completo', $retiro->fresh()->estado->codigo);

        // Completa: no admite lineas nuevas ni edicion; reabrir exige motivo.
        $this->actingAs($admin)->post(route('aereo.retiros.lineas.agregar', $retiro->id), $this->linea())->assertSessionHas('error');
        $this->assertSame(1, RetiroLinea::count());
        $this->actingAs($admin)->put(route('aereo.retiros.update', $retiro->id), $this->cabecera(['notas' => 'x']))->assertSessionHas('error');
        $this->actingAs($admin)->post(route('aereo.retiros.accion', $retiro->id), ['accion' => 'reabrir'])->assertSessionHas('error');
        $this->actingAs($admin)->post(route('aereo.retiros.accion', $retiro->id), ['accion' => 'reabrir', 'motivo' => 'Falto una linea'])->assertSessionHas('ok');
        $this->assertSame('borrador', $retiro->fresh()->estado->codigo);

        // Cancelar exige motivo y anula las lineas vigentes (nada queda huerfano).
        $this->actingAs($admin)->post(route('aereo.retiros.accion', $retiro->id), ['accion' => 'cancelar'])->assertSessionHas('error');
        $this->actingAs($admin)->post(route('aereo.retiros.accion', $retiro->id), ['accion' => 'cancelar', 'motivo' => 'El proveedor no pudo'])->assertSessionHas('ok');
        $this->assertSame('cancelado', $retiro->fresh()->estado->codigo);
        $this->assertSame('anulada', $linea->fresh()->estado->codigo);
        $this->actingAs($admin)->get(route('aereo.retiros.show', $retiro->id))->assertOk()->assertSee('PU-0000001');
        $this->actingAs($admin)->get(route('aereo.retiros.index'))->assertOk()->assertSee('PU-0000001');
    }

    public function test_awb_invalido_se_rechaza_y_el_numero_pu_avanza_sin_repetirse(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('aereo.retiros.store'), $this->cabecera());
        $this->actingAs($admin)->post(route('aereo.retiros.store'), $this->cabecera());
        $this->assertSame(['PU-0000001', 'PU-0000002'], Retiro::orderBy('id')->pluck('numero')->all());

        $retiro = Retiro::first();
        $this->actingAs($admin)->post(route('aereo.retiros.lineas.agregar', $retiro->id), $this->linea(['awb' => '134-12345670']))->assertSessionHasErrors('awb');
        $this->assertSame(0, RetiroLinea::count());
    }

    public function test_completar_exige_lugares_de_retiro_y_entrega(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('aereo.retiros.store'), ['empresa_transporte' => 'GEO']);
        $retiro = Retiro::firstOrFail();
        $this->actingAs($admin)->post(route('aereo.retiros.lineas.agregar', $retiro->id), $this->linea());

        $this->actingAs($admin)->post(route('aereo.retiros.accion', $retiro->id), ['accion' => 'completar'])->assertSessionHas('error');
        $this->assertSame('borrador', $retiro->fresh()->estado->codigo);
    }

    public function test_una_linea_solo_se_anula_con_motivo_y_nunca_se_borra(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('aereo.retiros.store'), $this->cabecera());
        $retiro = Retiro::firstOrFail();
        $this->actingAs($admin)->post(route('aereo.retiros.lineas.agregar', $retiro->id), $this->linea());
        $linea = RetiroLinea::firstOrFail();

        $this->actingAs($admin)->post(route('aereo.retiros.lineas.anular', [$retiro->id, $linea->id]), [])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('aereo.retiros.lineas.anular', [$retiro->id, $linea->id]), ['motivo' => 'Se cargo dos veces'])->assertSessionHas('ok');
        $this->assertSame('anulada', $linea->fresh()->estado->codigo);

        $this->assertNotNull($this->intentarSql(fn () => DB::table('aereo_retiro_lineas')->where('id', $linea->id)->delete()), 'La base debe impedir borrar la linea.');
        $this->assertNotNull($this->intentarSql(fn () => DB::table('aereo_retiros')->where('id', $retiro->id)->delete()), 'La base debe impedir borrar la orden.');
    }

    public function test_permisos_un_gerente_solo_ve_y_un_cliente_externo_no_entra(): void
    {
        $retiro = new Retiro($this->cabecera());
        $retiro->estado_id = Estado::idDe('retiro', 'borrador');
        $retiro->save();

        $gerente = $this->crearUsuario('gerente');
        $this->actingAs($gerente)->get(route('aereo.retiros.index'))->assertOk();
        $this->actingAs($gerente)->post(route('aereo.retiros.store'), $this->cabecera())->assertForbidden();
        $this->actingAs($gerente)->post(route('aereo.retiros.accion', $retiro->id), ['accion' => 'completar'])->assertForbidden();

        $cliente = Cliente::create(['codigo' => 'CLX', 'nombre' => 'Cliente X', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $externo = Usuario::create(['nombre' => 'Externo', 'email' => 'externo@cliente.test', 'clave' => 'clave-de-prueba-1', 'cliente_id' => $cliente->id, 'estado_id' => Estado::idDe('usuario', 'activo')]);
        $externo->asignarRol(Rol::where('codigo', 'cliente')->firstOrFail());
        $this->actingAs($externo)->get(route('aereo.retiros.index'))->assertForbidden();
        $this->actingAs($externo)->get(route('aereo.retiros.show', $retiro->id))->assertForbidden();
    }
}
