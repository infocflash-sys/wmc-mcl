<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Administracion\Modelos\Numeracion;
use App\Modulos\Administracion\Modelos\Parametro;
use App\Nucleo\Configuracion\Parametros;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Tests\TestCase;

/** Parametros editables, numeraciones atomicas y catalogos de configuracion del aereo. */
class ConfiguracionTest extends TestCase
{
    private function parametro(string $clave): Parametro
    {
        return Parametro::where('clave', $clave)->firstOrFail();
    }

    public function test_cambiar_un_parametro_exige_motivo_valida_el_rango_y_se_audita(): void
    {
        $admin = $this->crearUsuario('administrador');
        $p = $this->parametro('aereo.factor_max_cobrable');

        $this->actingAs($admin)->put(route('parametros.update', $p), ['valor' => '8'])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->put(route('parametros.update', $p), ['valor' => '0.5', 'motivo' => 'x'])->assertSessionHasErrors('valor');   // bajo el minimo (1)
        $this->actingAs($admin)->put(route('parametros.update', $p), ['valor' => 'abc', 'motivo' => 'x'])->assertSessionHasErrors('valor');

        $this->actingAs($admin)->put(route('parametros.update', $p), ['valor' => '8', 'motivo' => 'Cliente con carga liviana'])->assertSessionHasNoErrors();
        $this->assertSame(8.0, Guia::factorMaxCobrable());
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'modificar', 'entidad' => 'parametros', 'entidad_id' => $p->id, 'motivo' => 'Cliente con carga liviana']);
    }

    public function test_restaurar_y_desactivar_devuelven_el_valor_por_defecto(): void
    {
        $admin = $this->crearUsuario('administrador');
        $p = $this->parametro('aereo.max_bultos_por_carga');
        $this->actingAs($admin)->put(route('parametros.update', $p), ['valor' => '50', 'motivo' => 'x']);
        $this->assertSame(50, Parametros::obtener('aereo.max_bultos_por_carga'));

        $this->actingAs($admin)->post(route('parametros.estado', $p), ['estado' => 'inactivo', 'motivo' => 'prueba']);
        $this->assertSame(500, Parametros::obtener('aereo.max_bultos_por_carga'));      // inactivo: rige el defecto

        $this->actingAs($admin)->post(route('parametros.estado', $p), ['estado' => 'activo', 'motivo' => 'prueba']);
        $this->actingAs($admin)->post(route('parametros.restaurar', $p), ['motivo' => 'vuelta atras'])->assertSessionHasNoErrors();
        $this->assertSame(500, Parametros::obtener('aereo.max_bultos_por_carga'));
    }

    public function test_un_parametro_inexistente_devuelve_el_respaldo_sin_fallar(): void
    {
        $this->assertSame(7, Parametros::obtener('no.existe', 7));
    }

    public function test_el_tope_de_intentos_de_ingreso_sale_del_parametro(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->put(route('parametros.update', $this->parametro('seguridad.max_fallos_cuenta')), ['valor' => '3', 'motivo' => 'politica']);
        $this->post('/logout');

        $u = $this->crearUsuario();
        for ($i = 0; $i < 3; $i++) {
            \Illuminate\Support\Facades\RateLimiter::clear(mb_strtolower($u->email) . '|127.0.0.1');
            $this->post('/login', ['email' => $u->email, 'clave' => 'mala']);
        }
        $this->assertTrue($u->refresh()->estaEn('bloqueado'));
    }

    public function test_seguridad_no_admite_topes_absurdos(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->put(route('parametros.update', $this->parametro('seguridad.max_fallos_cuenta')), ['valor' => '1', 'motivo' => 'x'])->assertSessionHasErrors('valor');
        $this->actingAs($admin)->put(route('parametros.update', $this->parametro('seguridad.vigencia_recuperacion_min')), ['valor' => '100000', 'motivo' => 'x'])->assertSessionHasErrors('valor');
    }

    public function test_numeracion_otorga_numeros_correlativos_con_formato(): void
    {
        $this->assertSame('FA-00000001', Numeracion::tomar('factura'));
        $this->assertSame('FA-00000002', Numeracion::tomar('factura'));
        $this->assertSame('RE-00000001', Numeracion::tomar('recibo'));      // cada documento su contador
        $this->assertSame(3, Numeracion::where('codigo', 'factura')->value('siguiente_numero'));
    }

    public function test_numeracion_inexistente_o_inactiva_no_otorga_numeros(): void
    {
        $this->assertThrows(fn () => Numeracion::tomar('no_existe'), OperacionNoPermitida::class);
        Numeracion::where('codigo', 'recibo')->firstOrFail()->cambiarEstado('inactivo', 'prueba');
        $this->assertThrows(fn () => Numeracion::tomar('recibo'), OperacionNoPermitida::class);
    }

    public function test_la_numeracion_solo_avanza_y_el_cambio_se_audita(): void
    {
        $admin = $this->crearUsuario('administrador');
        $n = Numeracion::where('codigo', 'factura')->firstOrFail();
        Numeracion::tomar('factura');   // el proximo pasa a 2

        $this->actingAs($admin)->put(route('numeraciones.update', $n), ['prefijo' => 'FA-0001-', 'longitud' => 6, 'siguiente_numero' => 1, 'motivo' => 'x'])->assertSessionHasErrors('siguiente_numero');
        $this->actingAs($admin)->put(route('numeraciones.update', $n), ['prefijo' => 'FA-0001-', 'longitud' => 6, 'siguiente_numero' => 1500, 'motivo' => 'Migracion de otro sistema'])->assertSessionHasNoErrors();

        $this->assertSame('FA-0001-001500', Numeracion::tomar('factura'));
        $this->assertDatabaseHas('auditoria_movimientos', ['evento' => 'numeracion_modificada', 'entidad_id' => $n->id]);
    }

    public function test_tipos_de_booking_se_administran_con_casilla_y_el_operador_solo_consulta(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('tipos_booking.store'), ['codigo' => 'courier', 'nombre' => 'Courier'])->assertSessionHasNoErrors();   // casilla sin marcar
        $tipo = TipoBooking::where('codigo', 'courier')->firstOrFail();
        $this->assertFalse($tipo->requiere_recepcion);

        $this->actingAs($admin)->put(route('tipos_booking.update', $tipo->id), ['codigo' => 'courier', 'nombre' => 'Courier', 'requiere_recepcion' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($tipo->refresh()->requiere_recepcion);
        $this->actingAs($admin)->get(route('tipos_booking.index'))->assertOk()->assertSee('Courier');

        $operador = $this->crearUsuario('operador');
        $this->actingAs($operador)->get(route('tipos_booking.index'))->assertOk();
        $this->actingAs($operador)->post(route('tipos_booking.store'), ['codigo' => 'otro', 'nombre' => 'Otro'])->assertForbidden();
    }

    public function test_las_pantallas_de_configuracion_cargan_y_exigen_permiso(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->get(route('parametros.index'))->assertOk()->assertSee('Factor máximo de peso cobrable');
        $this->actingAs($admin)->get(route('numeraciones.index'))->assertOk()->assertSee('Factura');
        $this->actingAs($admin)->get(route('tipos_carga.index'))->assertOk();

        $gerente = $this->crearUsuario('gerente');
        $this->actingAs($gerente)->get(route('parametros.index'))->assertForbidden();
        $this->actingAs($gerente)->put(route('parametros.update', $this->parametro('aereo.factor_max_cobrable')), ['valor' => '9', 'motivo' => 'x'])->assertForbidden();
    }
}
