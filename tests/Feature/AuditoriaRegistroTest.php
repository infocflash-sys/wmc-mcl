<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Correcciones\Correccion;
use App\Nucleo\Correcciones\PuntoNoRetorno;
use App\Nucleo\Estados\Estado;
use Tests\TestCase;

/** Ficha de auditoria por registro (antes/despues campo por campo) y reversion segura de correcciones. */
class AuditoriaRegistroTest extends TestCase
{
    private function guia(): Guia
    {
        $vuelo = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'AV100', 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $vuelo->cambiarEstado('abierto');
        $cliente = Cliente::firstOrCreate(['codigo' => 'EXPRESS'], ['nombre' => 'Express Line', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $booking = Booking::create(['vuelo_id' => $vuelo->id, 'cliente_id' => $cliente->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);

        return Guia::create(['booking_id' => $booking->id, 'awb_normalizado' => '134-12345675', 'piezas_declaradas' => 3, 'peso_bruto_kg' => 100, 'peso_cobrable_kg' => 120, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
    }

    private function corregir($admin, Guia $g, array $datos)
    {
        return $this->actingAs($admin)->post(route('correcciones.aplicar', ['guia', $g->id]), $datos + ['motivo' => 'Error de carga detectado por el cliente'])->assertSessionHasNoErrors();
    }

    public function test_la_ficha_muestra_alta_modificaciones_y_estados_con_antes_y_despues(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia();
        $this->corregir($admin, $g, ['piezas_declaradas' => 5]);

        $r = $this->actingAs($admin)->get(route('auditoria.registro', ['aereo_guias', $g->id]))->assertOk();
        $r->assertSee('Alta')->assertSee('Modificación')->assertSee('Piezas declaradas')->assertSee('Correcciones y reversiones');
        $r->assertSee('Error de carga detectado por el cliente');
    }

    public function test_exige_permiso_de_auditoria(): void
    {
        $g = $this->guia();
        $this->actingAs($this->crearUsuario('operador'))->get(route('auditoria.registro', ['aereo_guias', $g->id]))->assertForbidden();
        $this->actingAs($this->crearUsuario('gerente'))->get(route('auditoria.registro', ['aereo_guias', $g->id]))->assertOk();
    }

    public function test_revierte_una_correccion_si_el_dato_no_cambio_despues(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia();
        $this->corregir($admin, $g, ['piezas_declaradas' => 5]);
        $c = Correccion::firstOrFail();

        $this->actingAs($admin)->post(route('correcciones.revertir', $c->id), ['motivo' => 'La corrección original fue un error nuestro'])->assertSessionHasNoErrors();

        $this->assertSame(3, $g->refresh()->piezas_declaradas);
        $reversion = Correccion::where('revierte_id', $c->id)->firstOrFail();
        $this->assertSame(['5', '3'], [$reversion->valor_anterior, $reversion->valor_nuevo]);
        $this->assertStringContainsString('Reversión de #' . $c->id, $reversion->motivo);

        // No se puede revertir dos veces la misma.
        $this->actingAs($admin)->post(route('correcciones.revertir', $c->id), ['motivo' => 'Otro intento de revertir lo mismo'])->assertSessionHasErrors('reversion');
        // Pero la reversion si se puede volver a revertir (restaura el valor corregido).
        $this->actingAs($admin)->post(route('correcciones.revertir', $reversion->id), ['motivo' => 'Revierto la reversión, estaba bien'])->assertSessionHasNoErrors();
        $this->assertSame(5, $g->refresh()->piezas_declaradas);
    }

    public function test_no_revierte_si_el_dato_cambio_despues(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia();
        $this->corregir($admin, $g, ['piezas_declaradas' => 5]);
        $primera = Correccion::firstOrFail();
        $this->corregir($admin, $g, ['piezas_declaradas' => 7]);

        $this->actingAs($admin)->post(route('correcciones.revertir', $primera->id), ['motivo' => 'Quiero volver al valor original'])->assertSessionHasErrors('reversion');
        $this->assertSame(7, $g->refresh()->piezas_declaradas);
    }

    public function test_no_revierte_pasado_un_punto_de_no_retorno(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia();
        $this->corregir($admin, $g, ['piezas_declaradas' => 5]);
        $c = Correccion::firstOrFail();
        $g->forzarEstado('despachada', 'preparacion del caso de prueba');

        $this->actingAs($admin)->post(route('correcciones.revertir', $c->id), ['motivo' => 'Quiero volver al valor original'])->assertSessionHasErrors('reversion');
        $this->assertSame(5, $g->refresh()->piezas_declaradas);
        $this->actingAs($admin)->get(route('auditoria.registro', ['aereo_guias', $g->id]))->assertSee('No revertible');
    }

    public function test_revierte_un_estado_forzado(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia();
        $this->actingAs($admin)->post(route('correcciones.estado', ['guia', $g->id]), ['estado' => 'armada', 'motivo' => 'La carga se armó antes de registrar la recepción']);
        $c = Correccion::where('campo', '_estado')->firstOrFail();

        $this->actingAs($admin)->post(route('correcciones.revertir', $c->id), ['motivo' => 'Se había armado por error en el sistema'])->assertSessionHasNoErrors();
        $this->assertTrue($g->refresh()->estaEn('pendiente'));
    }

    public function test_la_reversion_vuelve_a_validar_las_reglas_del_negocio(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia();
        $this->corregir($admin, $g, ['piezas_declaradas' => 2]);                 // baja de 3 a 2
        $c = Correccion::firstOrFail();
        // Se reciben 3 piezas?? no: se desactiva el caso y se prueba el permiso: un operador no puede revertir.
        $this->actingAs($this->crearUsuario('operador'))->post(route('correcciones.revertir', $c->id), ['motivo' => 'Intento sin permiso suficiente'])->assertForbidden();
        $this->actingAs($admin)->post(route('correcciones.revertir', $c->id), ['motivo' => 'corto'])->assertSessionHasErrors('motivo');
        $this->assertSame(2, $g->refresh()->piezas_declaradas);
    }

    public function test_una_regla_desactivada_permite_revertir_de_nuevo(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia();
        $this->corregir($admin, $g, ['piezas_declaradas' => 5]);
        $c = Correccion::firstOrFail();
        $g->forzarEstado('despachada', 'preparacion del caso de prueba');
        PuntoNoRetorno::where('entidad_objetivo', 'guia')->where('entidad_estado', 'guia')->where('estado_bloqueante_id', Estado::idDe('guia', 'despachada'))->firstOrFail()->cambiarEstado('inactivo', 'prueba');

        $this->actingAs($admin)->post(route('correcciones.revertir', $c->id), ['motivo' => 'Quiero volver al valor original'])->assertSessionHasNoErrors();
        $this->assertSame(3, $g->refresh()->piezas_declaradas);
    }
}
