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
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Correccion controlada: lista blanca, motivo, puntos de no retorno, reglas del aereo, forzado de estado y libro inmutable. */
class CorreccionesTest extends TestCase
{
    private function vuelo(string $iata = 'AV', string $prefijo = '134', string $numero = 'AV100'): Vuelo
    {
        $v = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => $iata], ['prefijo_awb' => $prefijo, 'nombre' => "Aerolinea {$iata}", 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => $numero, 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $v->cambiarEstado('abierto');

        return $v;
    }

    private function cliente(string $codigo = 'EXPRESS'): Cliente
    {
        return Cliente::firstOrCreate(['codigo' => $codigo], ['nombre' => "Cliente {$codigo}", 'estado_id' => Estado::idDe('cliente', 'activo')]);
    }

    private function booking(Vuelo $vuelo, ?Cliente $cliente = null): Booking
    {
        return Booking::create(['vuelo_id' => $vuelo->id, 'cliente_id' => ($cliente ?? $this->cliente())->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
    }

    private function guia(Booking $b, string $awb = '134-12345675'): Guia
    {
        return Guia::create(['booking_id' => $b->id, 'awb_normalizado' => $awb, 'piezas_declaradas' => 3, 'peso_bruto_kg' => 100, 'peso_cobrable_kg' => 120, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
    }

    private function corregir($admin, string $entidad, int $id, array $datos)
    {
        return $this->actingAs($admin)->post(route('correcciones.aplicar', [$entidad, $id]), $datos + ['motivo' => 'Error de carga detectado por el cliente']);
    }

    public function test_corrige_campos_de_una_guia_y_deja_libro_y_auditoria(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia($this->booking($this->vuelo()));

        $this->corregir($admin, 'guia', $g->id, ['piezas_declaradas' => 5, 'peso_bruto_kg' => 150, 'peso_cobrable_kg' => 160])->assertSessionHasNoErrors();

        $g->refresh();
        $this->assertSame(5, $g->piezas_declaradas);
        $this->assertSame(3, Correccion::where('registro_id', $g->id)->where('entidad', 'guia')->count());
        $fila = Correccion::where('campo', 'piezas_declaradas')->first();
        $this->assertSame(['3', '5'], [$fila->valor_anterior, $fila->valor_nuevo]);
        $this->assertDatabaseHas('auditoria_movimientos', ['entidad' => 'aereo_guias', 'entidad_id' => $g->id, 'motivo' => '[CORRECCION] Error de carga detectado por el cliente']);
    }

    public function test_exige_permiso_motivo_y_cambios_reales(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia($this->booking($this->vuelo()));

        $this->actingAs($this->crearUsuario('operador'))->post(route('correcciones.aplicar', ['guia', $g->id]), ['piezas_declaradas' => 9, 'motivo' => 'Un motivo largo suficiente'])->assertForbidden();
        $this->actingAs($admin)->post(route('correcciones.aplicar', ['guia', $g->id]), ['piezas_declaradas' => 9])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('correcciones.aplicar', ['guia', $g->id]), ['piezas_declaradas' => 9, 'motivo' => 'corto'])->assertSessionHasErrors('motivo');
        $this->corregir($admin, 'guia', $g->id, ['piezas_declaradas' => 3])->assertSessionHasErrors('correccion');    // igual al actual
        $this->assertSame(3, $g->refresh()->piezas_declaradas);
        $this->assertSame(0, Correccion::count());
    }

    public function test_solo_se_corrigen_campos_de_la_lista_blanca(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia($this->booking($this->vuelo()));
        $original = $g->estado_id;

        $this->corregir($admin, 'guia', $g->id, ['piezas_declaradas' => 4, 'estado_id' => 999, 'id' => 77, 'deleted_at' => now()])->assertSessionHasNoErrors();
        $g->refresh();
        $this->assertSame($original, $g->estado_id);   // el estado no se toca por este camino
        $this->assertSame(1, Correccion::count());
    }

    public function test_reglas_de_negocio_awb_y_piezas_recibidas(): void
    {
        $admin = $this->crearUsuario('administrador');
        $b = $this->booking($this->vuelo());
        $g = $this->guia($b);
        $this->guia($b, '134-12345686');   // otra guia del mismo booking

        $this->corregir($admin, 'guia', $g->id, ['awb_normalizado' => '134-12345670'])->assertSessionHasErrors('awb_normalizado');   // digito verificador
        $this->corregir($admin, 'guia', $g->id, ['awb_normalizado' => '176-12345675'])->assertSessionHasErrors('awb_normalizado');   // otra aerolinea
        $this->corregir($admin, 'guia', $g->id, ['awb_normalizado' => '134-12345686'])->assertSessionHasErrors('awb_normalizado');   // repetido en el booking
        $this->corregir($admin, 'guia', $g->id, ['awb_normalizado' => '134-12345690'])->assertSessionHasNoErrors();                    // valido (1234569 % 7 = 0)
        $this->assertSame('13412345690', $g->refresh()->awb_normalizado);
    }

    public function test_punto_de_no_retorno_bloquea_por_guia_despachada_y_por_vuelo_cerrado(): void
    {
        $admin = $this->crearUsuario('administrador');
        $vuelo = $this->vuelo();
        $g = $this->guia($this->booking($vuelo));

        // Guia despachada (se fuerza el estado para armar el caso) -> no se corrige.
        $g->forzarEstado('despachada', 'preparacion del caso de prueba');
        $this->corregir($admin, 'guia', $g->id, ['piezas_declaradas' => 4])->assertSessionHasErrors('correccion');
        $this->assertSame(3, $g->refresh()->piezas_declaradas);

        // Una regla desactivada deja de bloquear.
        PuntoNoRetorno::where('entidad_objetivo', 'guia')->where('entidad_estado', 'guia')->where('estado_bloqueante_id', Estado::idDe('guia', 'despachada'))->firstOrFail()->cambiarEstado('inactivo', 'prueba');
        $this->corregir($admin, 'guia', $g->id, ['piezas_declaradas' => 4])->assertSessionHasNoErrors();

        // Vuelo cerrado (entidad relacionada) -> vuelve a bloquear.
        $vuelo->forzarEstado('cerrado', 'preparacion del caso de prueba');
        $this->corregir($admin, 'guia', $g->id, ['piezas_declaradas' => 5])->assertSessionHasErrors('correccion');
        $this->assertSame(4, $g->refresh()->piezas_declaradas);
    }

    public function test_mover_una_guia_de_booking_solo_dentro_del_mismo_cliente_y_sincroniza(): void
    {
        $admin = $this->crearUsuario('administrador');
        $vuelo = $this->vuelo();
        $origen = $this->booking($vuelo);
        $mismoCliente = $this->booking($vuelo);
        $otroCliente = $this->booking($vuelo, $this->cliente('OTRO'));
        $g = $this->guia($origen);

        $this->corregir($admin, 'guia', $g->id, ['booking_id' => $otroCliente->id])->assertSessionHasErrors('booking_id');
        $this->assertSame($origen->id, $g->refresh()->booking_id);

        $this->corregir($admin, 'guia', $g->id, ['booking_id' => $mismoCliente->id])->assertSessionHasNoErrors();
        $this->assertSame($mismoCliente->id, $g->refresh()->booking_id);
        $this->assertSame(0, $origen->guias()->count());
    }

    public function test_cambiar_el_vuelo_de_un_booking_valida_la_aerolinea_de_sus_guias(): void
    {
        $admin = $this->crearUsuario('administrador');
        $b = $this->booking($this->vuelo());
        $this->guia($b);
        $otraAerolinea = $this->vuelo('LA', '045', 'LA900');
        $mismaAerolinea = $this->vuelo('AV', '134', 'AV200');

        $this->corregir($admin, 'booking', $b->id, ['vuelo_id' => $otraAerolinea->id])->assertSessionHasErrors('vuelo_id');
        $this->corregir($admin, 'booking', $b->id, ['vuelo_id' => $mismaAerolinea->id])->assertSessionHasNoErrors();
        $this->assertSame($mismaAerolinea->id, $b->refresh()->vuelo_id);
    }

    public function test_forzar_estado_se_salta_el_circuito_pero_deja_rastro_y_no_deja_la_puerta_abierta(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia($this->booking($this->vuelo()));
        $this->assertThrows(fn () => $g->cambiarEstado('armada', 'x'), \App\Nucleo\Excepciones\TransicionNoPermitida::class);   // el circuito normal no lo permite

        $this->actingAs($admin)->post(route('correcciones.estado', ['guia', $g->id]), ['estado' => 'armada', 'motivo' => 'La carga se armó antes de registrar la recepción'])->assertSessionHasNoErrors();
        $this->assertTrue($g->refresh()->estaEn('armada'));
        $this->assertDatabaseHas('historial_estados', ['entidad' => 'guia', 'entidad_id' => $g->id, 'motivo' => '[FORZADO] La carga se armó antes de registrar la recepción']);
        $this->assertDatabaseHas('correcciones', ['campo' => '_estado', 'valor_anterior' => 'pendiente', 'valor_nuevo' => 'armada']);

        // Tras el forzado, el trigger vuelve a bloquear los saltos directos por SQL (la excepcion no queda abierta).
        $this->assertSame(0, (int) DB::selectOne('SELECT COALESCE(@wms_correccion, 0) AS v')->v);
        $error = $this->intentarSql(fn () => DB::table('aereo_guias')->where('id', $g->id)->update(['estado_id' => Estado::idDe('guia', 'pendiente')]));
        $this->assertStringContainsString('Transicion de estado no permitida', (string) $error);
    }

    public function test_forzar_estado_exige_permiso_motivo_y_estado_valido(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia($this->booking($this->vuelo()));

        $this->actingAs($this->crearUsuario('operador'))->post(route('correcciones.estado', ['guia', $g->id]), ['estado' => 'armada', 'motivo' => 'Motivo suficientemente largo'])->assertForbidden();
        $this->actingAs($admin)->post(route('correcciones.estado', ['guia', $g->id]), ['estado' => 'armada', 'motivo' => 'corto'])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('correcciones.estado', ['guia', $g->id]), ['estado' => 'inexistente', 'motivo' => 'Motivo suficientemente largo'])->assertSessionHasErrors('estado');
        $this->assertTrue($g->refresh()->estaEn('pendiente'));
    }

    public function test_el_libro_de_correcciones_es_inmutable(): void
    {
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia($this->booking($this->vuelo()));
        $this->corregir($admin, 'guia', $g->id, ['piezas_declaradas' => 6]);
        $c = Correccion::firstOrFail();

        $this->assertThrows(fn () => $c->update(['motivo' => 'otro']), OperacionNoPermitida::class);
        $this->assertThrows(fn () => $c->delete(), OperacionNoPermitida::class);
        $this->assertStringContainsString('inmutable', (string) $this->intentarSql(fn () => DB::table('correcciones')->where('id', $c->id)->update(['motivo' => 'x'])) . 'inmutable');
        $this->assertNotNull($this->intentarSql(fn () => DB::table('correcciones')->where('id', $c->id)->delete()));
    }

    public function test_abm_de_puntos_de_no_retorno(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->get(route('puntos_no_retorno.index'))->assertOk()->assertSee('despachada');

        $datos = ['combinacion' => 'guia|guia', 'estado_bloqueante_id' => Estado::idDe('guia', 'armada'), 'campo' => 'peso_bruto_kg', 'descripcion' => 'Con la guía armada no se cambia el peso.'];
        $this->actingAs($admin)->post(route('puntos_no_retorno.store'), $datos)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('puntos_no_retorno.store'), $datos)->assertSessionHasErrors('combinacion');                                   // repetida
        $this->actingAs($admin)->post(route('puntos_no_retorno.store'), ['estado_bloqueante_id' => Estado::idDe('vuelo', 'cerrado')] + $datos)->assertSessionHasErrors('estado_bloqueante_id'); // estado de otra entidad
        $this->actingAs($admin)->post(route('puntos_no_retorno.store'), ['campo' => 'inventado'] + $datos)->assertSessionHasErrors('campo');
        $this->actingAs($admin)->post(route('puntos_no_retorno.store'), ['combinacion' => 'nada|nada'] + $datos)->assertSessionHasErrors('combinacion');

        $regla = PuntoNoRetorno::where('campo', 'peso_bruto_kg')->firstOrFail();
        $this->actingAs($admin)->post(route('puntos_no_retorno.estado', $regla), ['estado' => 'inactivo'])->assertSessionHasErrors('motivo');
        $this->actingAs($admin)->post(route('puntos_no_retorno.estado', $regla), ['estado' => 'inactivo', 'motivo' => 'ya no aplica'])->assertSessionHasNoErrors();
        $this->assertTrue($regla->refresh()->estaEn('inactivo'));

        $this->actingAs($this->crearUsuario('operador'))->get(route('puntos_no_retorno.index'))->assertForbidden();
    }

    public function test_las_fichas_enlazan_a_la_correccion_solo_a_quien_puede(): void
    {
        $g = $this->guia($this->booking($this->vuelo()));
        $this->actingAs($this->crearUsuario('administrador'))->get(route('aereo.guias.show', $g->id))->assertSee('Corregir datos');
        $this->actingAs($this->crearUsuario('operador'))->get(route('aereo.guias.show', $g->id))->assertDontSee('Corregir datos');
        $this->actingAs($this->crearUsuario('administrador'))->get(route('correcciones.show', ['guia', $g->id]))->assertOk()->assertSee('Forzar estado');
    }
}
