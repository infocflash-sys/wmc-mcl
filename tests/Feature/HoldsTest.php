<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Hold;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Documentos\Documento;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * HOLDS de carga y DOCUMENTOS con versiones: circuito completo por pantalla, versionado de la foto (nunca se pisa ni se
 * borra), instruccion y liberacion, permisos y aislamiento por cliente (un cliente solo ve y descarga lo suyo).
 */
class HoldsTest extends TestCase
{
    private function cliente(string $codigo): Cliente
    {
        return Cliente::create(['codigo' => $codigo, 'nombre' => "Cliente $codigo", 'estado_id' => Estado::idDe('cliente', 'activo')]);
    }

    /** Guia pendiente de un cliente, dentro de un vuelo abierto. */
    private function guia(Cliente $c, string $awb): Guia
    {
        $v = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => 'AV' . random_int(100, 999), 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $v->cambiarEstado('abierto');
        $b = Booking::create(['vuelo_id' => $v->id, 'cliente_id' => $c->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);

        return Guia::create(['booking_id' => $b->id, 'awb_normalizado' => $awb, 'piezas_declaradas' => 2, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 12, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
    }

    private function hold(Guia $g, string $estado = 'informado'): Hold
    {
        $h = new Hold(['guia_id' => $g->id]);
        $h->estado_id = Estado::idDe('hold', $estado);
        $h->save();

        return $h;
    }

    private function foto(string $nombre = 'hold.jpg'): UploadedFile
    {
        // Archivo de prueba sin GD (el contenedor no la trae): solo importan el nombre, el tipo y el tamano.
        return UploadedFile::fake()->create($nombre, 20, 'image/jpeg');
    }

    public function test_circuito_completo_informar_foto_instruccion_y_liberacion(): void
    {
        Storage::fake('local');
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia($this->cliente('CLA'), '134-12345675');

        $this->actingAs($admin)->post(route('aereo.holds.store'), ['guia_id' => $g->id, 'tiene_bolsa' => 1])->assertRedirect();
        $hold = Hold::firstOrFail();
        $this->assertSame('informado', $hold->estado->codigo);
        $this->assertTrue($hold->tiene_bolsa);
        $this->assertFalse($hold->tiene_caja);

        // Subir la foto pasa el hold a "foto_tomada".
        $this->actingAs($admin)->post(route('aereo.holds.foto', $hold->id), ['foto' => $this->foto()])->assertSessionHasNoErrors();
        $this->assertSame('foto_tomada', $hold->fresh()->estado->codigo);

        // Pedir instruccion y registrar "volar en otro vuelo" lo completa.
        $this->actingAs($admin)->post(route('aereo.holds.accion', $hold->id), ['accion' => 'pedir_instruccion'])->assertSessionHas('ok');
        $this->assertSame('pendiente_instruccion', $hold->fresh()->estado->codigo);
        $this->actingAs($admin)->post(route('aereo.holds.instruccion', $hold->id), ['vuelo_alterno_numero' => 'LA800', 'vuelo_alterno_mawb' => '045-22222222'])->assertSessionHasNoErrors();
        $hold = $hold->fresh();
        $this->assertSame('completado', $hold->estado->codigo);
        $this->assertSame('volar', $hold->instruccion);
        $this->assertSame($admin->id, $hold->instruccion_por_id);

        // Un hold completado exige motivo para reabrirse.
        $this->actingAs($admin)->post(route('aereo.holds.accion', $hold->id), ['accion' => 'reabrir'])->assertSessionHas('error');
        $this->actingAs($admin)->post(route('aereo.holds.accion', $hold->id), ['accion' => 'reabrir', 'motivo' => 'Se cargo mal la instruccion'])->assertSessionHas('ok');
        $this->assertSame('foto_tomada', $hold->fresh()->estado->codigo);

        // Liberacion por la autoridad.
        $this->actingAs($admin)->post(route('aereo.holds.liberar', $hold->id), ['liberado_por' => 'Oficial CBP', 'notas_cbp' => 'Confirmado'])->assertSessionHasNoErrors();
        $this->assertSame('completado', $hold->fresh()->estado->codigo);
        $this->assertSame('Oficial CBP', $hold->fresh()->liberado_por);
        $this->actingAs($admin)->get(route('aereo.holds.show', $hold->id))->assertOk()->assertSee('Oficial CBP');
        $this->actingAs($admin)->get(route('aereo.holds.index'))->assertOk();
    }

    public function test_la_foto_se_versiona_y_la_anterior_se_conserva(): void
    {
        Storage::fake('local');
        $admin = $this->crearUsuario('administrador');
        $hold = $this->hold($this->guia($this->cliente('CLA'), '134-12345675'));

        $this->actingAs($admin)->post(route('aereo.holds.foto', $hold->id), ['foto' => $this->foto('a.jpg')]);
        $this->actingAs($admin)->post(route('aereo.holds.foto', $hold->id), ['foto' => $this->foto('b.jpg')]);

        $versiones = Documento::where('tipo', 'foto_hold')->orderBy('version')->get();
        $this->assertSame([1, 2], $versiones->pluck('version')->all());
        $this->assertSame(['reemplazado', 'vigente'], $versiones->map(fn ($d) => $d->estado->codigo)->all());
        $this->assertSame('b.jpg', $hold->documentoVigente('foto_hold')->nombre_original);
        foreach ($versiones as $d) {
            Storage::disk('local')->assertExists($d->ruta);   // ninguna version se borra del disco
        }
        // El documento tampoco se puede borrar ni por el modelo ni por SQL.
        $this->assertThrows(fn () => $versiones[0]->delete(), \App\Nucleo\Excepciones\OperacionNoPermitida::class);
        $this->assertSame(2, Documento::count());
    }

    public function test_la_foto_exige_un_archivo_valido_y_un_hold_abierto(): void
    {
        Storage::fake('local');
        $admin = $this->crearUsuario('administrador');
        $hold = $this->hold($this->guia($this->cliente('CLA'), '134-12345675'));

        $this->actingAs($admin)->post(route('aereo.holds.foto', $hold->id), [])->assertSessionHasErrors('foto');
        $this->actingAs($admin)->post(route('aereo.holds.foto', $hold->id), ['foto' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('foto');
        $this->assertSame(0, Documento::count());

        $completado = $this->hold($this->guia($this->cliente('CLB'), '134-12345686'), 'foto_tomada');
        $completado->cambiarEstado('completado');
        $this->actingAs($admin)->post(route('aereo.holds.foto', $completado->id), ['foto' => $this->foto()])->assertSessionHas('error');
        $this->assertSame(0, Documento::count());
    }

    public function test_no_se_salta_la_secuencia_de_estados(): void
    {
        $admin = $this->crearUsuario('administrador');
        $hold = $this->hold($this->guia($this->cliente('CLA'), '134-12345675'));

        // Informado no se libera ni se instruye: falta la foto / la espera de instruccion.
        $this->actingAs($admin)->post(route('aereo.holds.liberar', $hold->id), ['liberado_por' => 'X'])->assertSessionHas('error');
        $this->actingAs($admin)->post(route('aereo.holds.instruccion', $hold->id), ['vuelo_alterno_numero' => 'LA1'])->assertSessionHas('error');
        $this->assertSame('informado', $hold->fresh()->estado->codigo);
        $this->assertThrows(fn () => $hold->cambiarEstado('completado'), \App\Nucleo\Excepciones\OperacionNoPermitida::class);
    }

    public function test_permisos_el_gerente_consulta_y_no_opera(): void
    {
        $g = $this->guia($this->cliente('CLA'), '134-12345675');
        $hold = $this->hold($g);
        $gerente = $this->crearUsuario('gerente');

        $this->actingAs($gerente)->get(route('aereo.holds.index'))->assertOk();
        $this->actingAs($gerente)->get(route('aereo.holds.show', $hold->id))->assertOk();
        $this->actingAs($gerente)->post(route('aereo.holds.store'), ['guia_id' => $g->id])->assertForbidden();
        $this->actingAs($gerente)->post(route('aereo.holds.foto', $hold->id), ['foto' => $this->foto()])->assertForbidden();
        $this->actingAs($gerente)->post(route('aereo.holds.liberar', $hold->id), ['liberado_por' => 'X'])->assertForbidden();
    }

    public function test_un_cliente_ve_y_descarga_solo_sus_holds(): void
    {
        Storage::fake('local');
        $a = $this->cliente('CLA');
        $b = $this->cliente('CLB');
        $holdA = $this->hold($this->guia($a, '134-12345675'));
        $holdB = $this->hold($this->guia($b, '134-12345686'));
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('aereo.holds.foto', $holdA->id), ['foto' => $this->foto()]);
        $this->actingAs($admin)->post(route('aereo.holds.foto', $holdB->id), ['foto' => $this->foto()]);
        $docA = $holdA->documentos()->firstOrFail();
        $docB = $holdB->documentos()->firstOrFail();

        $u = Usuario::create(['nombre' => 'Externo A', 'email' => 'a@cliente.test', 'clave' => 'clave-de-prueba-1', 'cliente_id' => $a->id, 'estado_id' => Estado::idDe('usuario', 'activo')]);
        $u->asignarRol(Rol::where('codigo', 'cliente')->firstOrFail());

        $this->actingAs($u)->get(route('aereo.holds.index'))->assertOk()->assertSee('#' . $holdA->id)->assertDontSee('/aereo/holds/' . $holdB->id);
        $this->actingAs($u)->get(route('aereo.holds.show', $holdA->id))->assertOk();
        $this->actingAs($u)->get(route('aereo.holds.show', $holdB->id))->assertNotFound();
        $this->actingAs($u)->get(route('documentos.descargar', $docA->id))->assertOk();
        $this->actingAs($u)->get(route('documentos.descargar', $docB->id))->assertNotFound();   // ni el documento existe para el
        // Un cliente solo consulta: no informa ni sube fotos.
        $this->actingAs($u)->post(route('aereo.holds.foto', $holdA->id), ['foto' => $this->foto()])->assertForbidden();
    }

    public function test_cada_accion_del_hold_deja_autor_y_auditoria(): void
    {
        Storage::fake('local');
        $admin = $this->crearUsuario('administrador');
        $g = $this->guia($this->cliente('CLA'), '134-12345675');
        $this->actingAs($admin)->post(route('aereo.holds.store'), ['guia_id' => $g->id]);
        $hold = Hold::firstOrFail();
        $this->actingAs($admin)->post(route('aereo.holds.foto', $hold->id), ['foto' => $this->foto()]);

        $this->assertSame($admin->id, $hold->fresh()->creado_por_id);
        $this->assertSame($admin->id, Documento::firstOrFail()->creado_por_id);
        $this->assertDatabaseHas('auditoria_movimientos', ['entidad' => 'aereo_holds', 'entidad_id' => $hold->id, 'usuario_id' => $admin->id]);
        $this->assertDatabaseHas('auditoria_movimientos', ['entidad' => 'documentos', 'usuario_id' => $admin->id]);
    }
}
