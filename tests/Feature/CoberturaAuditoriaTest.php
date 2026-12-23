<?php

namespace Tests\Feature;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Bulto;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Recepcion;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\TipoCarga;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Auditoria\RegistroAuditoria;
use App\Nucleo\Concerns\Auditable;
use App\Nucleo\Estados\Estado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * COBERTURA DE AUDITORIA: garantiza que toda accion de un usuario deja rastro con su autor, en la bitacora
 * (`auditoria_movimientos`) y en la propia tabla (`creado_por_id` / `actualizado_por_id` + `created_at` / `updated_at`).
 * Incluye guardas de arquitectura: si manana alguien agrega un modelo, una tabla o una escritura directa sin auditoria, falla.
 */
class CoberturaAuditoriaTest extends TestCase
{
    /** Modelos que NO usan Auditable, y por que (ellos mismos son bitacoras o se auditan a mano). */
    private const SIN_AUDITABLE = [
        'Estado' => 'catalogo: EstadoController audita a mano cada alta, cambio y activacion',
        'HistorialEstado' => 'es una bitacora inmutable',
        'RegistroAuditoria' => 'es la bitacora de auditoria',
        'Correccion' => 'es el libro inmutable de correcciones',
    ];

    /** Escrituras directas (DB::table) permitidas por archivo y cuantas: cada una esta auditada a mano o no es una accion de usuario. */
    private const ESCRITURAS_DIRECTAS = [
        'app/Modulos/Administracion/Http/Controllers/RecuperacionClaveController.php' => 3, // tokens de recuperacion: se audita solicitud y restablecimiento
        'app/Modulos/Administracion/Http/Controllers/TransicionController.php' => 3,       // transiciones: ServicioAuditoria::registrar en cada una
        'app/Modulos/Aereo/Servicios/ServicioSplitGuias.php' => 2,                          // reparto de bultos y recepciones de un split: UN registro resumen 'split_repartido' (sin una fila de auditoria por bulto)
        'app/Nucleo/Estados/DeclaradorEstados.php' => 1,                                    // carga de datos de los seeders, no es accion de usuario
    ];

    private function vuelo(string $numero = 'AV100'): Vuelo
    {
        $v = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => $numero, 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);

        return $v;
    }

    private function auditado(string $tabla, int $id, string $evento, int $usuarioId): bool
    {
        return RegistroAuditoria::where('entidad', $tabla)->where('entidad_id', $id)->where('evento', $evento)->where('usuario_id', $usuarioId)->exists();
    }

    // ---------- Guardas de arquitectura ----------

    public function test_todo_modelo_de_negocio_usa_auditable_salvo_las_bitacoras(): void
    {
        $revisados = 0;
        foreach (File::allFiles(app_path()) as $archivo) {
            $codigo = $archivo->getContents();
            if (! preg_match('/^namespace (.+);/m', $codigo, $ns) || ! preg_match('/^class (\w+) extends (Model|Authenticatable)\b/m', $codigo, $c)) {
                continue;
            }
            $revisados++;
            $clase = $ns[1] . '\\' . $c[1];
            $this->assertTrue(
                in_array(Auditable::class, class_uses_recursive($clase), true) || isset(self::SIN_AUDITABLE[$c[1]]),
                "El modelo {$c[1]} no usa Auditable y no esta en la lista de excepciones justificadas: sus acciones no quedarian registradas."
            );
        }
        $this->assertGreaterThan(20, $revisados);
    }

    public function test_toda_tabla_de_accion_registra_quien_la_creo_y_quien_la_modifico(): void
    {
        $tablas = DB::table('information_schema.COLUMNS')->whereRaw('TABLE_SCHEMA = DATABASE()')->where('COLUMN_NAME', 'estado_id')->pluck('TABLE_NAME')->push('estados', 'estado_transiciones')->unique();
        $this->assertGreaterThan(20, $tablas->count());
        foreach ($tablas as $tabla) {
            foreach (['creado_por_id', 'actualizado_por_id', 'created_at', 'updated_at'] as $columna) {
                $this->assertTrue(\Schema::hasColumn($tabla, $columna), "La tabla {$tabla} no tiene la columna {$columna}.");
            }
        }
    }

    public function test_no_hay_escrituras_directas_a_la_base_sin_revisar(): void
    {
        $reales = [];
        foreach (File::allFiles(app_path()) as $archivo) {
            if (str_starts_with($archivo->getRelativePath(), 'Console')) {
                continue;
            }
            $n = preg_match_all('/DB::table\([^;]*?\)\s*(?:->[A-Za-z]+\([^;]*?\)\s*)*->(insert|insertGetId|insertOrIgnore|update|delete|upsert)\(/s', $archivo->getContents());
            if ($n) {
                $reales['app/' . str_replace('\\', '/', $archivo->getRelativePathname())] = $n;
            }
        }
        $this->assertSame(self::ESCRITURAS_DIRECTAS, $reales, 'Hay una escritura directa nueva (o desaparecio una): hay que auditarla a mano y registrarla en la lista de este test.');
    }

    // ---------- Comportamiento: cada accion deja rastro con su autor ----------

    public function test_alta_cambio_y_estado_de_vuelo_booking_guia_recepcion_y_bulto_dejan_rastro_con_autor(): void
    {
        $u = $this->crearUsuario('administrador');
        $this->actingAs($u);

        $vuelo = $this->vuelo();
        $vuelo->cambiarEstado('abierto');
        $cliente = Cliente::create(['codigo' => 'AUD', 'nombre' => 'Cliente Auditado', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $booking = Booking::create(['vuelo_id' => $vuelo->id, 'cliente_id' => $cliente->id, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
        $guia = Guia::create(['booking_id' => $booking->id, 'awb_normalizado' => '134-12345675', 'piezas_declaradas' => 3, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 12, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
        $recepcion = Recepcion::create(['guia_id' => $guia->id, 'tipo_carga_id' => TipoCarga::where('codigo', 'loose')->value('id'), 'estado_id' => Estado::idDe('recepcion', 'pendiente_fisica')]);
        $bulto = Bulto::create(['recepcion_id' => $recepcion->id, 'numero_pieza' => 1, 'estado_id' => Estado::idDe('bulto', 'recibido')]);

        foreach ([['aereo_vuelos', $vuelo], ['clientes', $cliente], ['aereo_bookings', $booking], ['aereo_guias', $guia], ['aereo_recepciones', $recepcion], ['aereo_bultos', $bulto]] as [$tabla, $m]) {
            $this->assertTrue($this->auditado($tabla, $m->id, 'crear', $u->id), "alta de {$tabla} sin auditoria con autor");
            $this->assertSame($u->id, DB::table($tabla)->where('id', $m->id)->value('creado_por_id'), "{$tabla}.creado_por_id");
        }

        // Edicion de datos y cambio de estado: cada uno con su evento y su autor.
        $otro = $this->crearUsuario('administrador');
        $this->actingAs($otro);
        $guia->refresh();
        $guia->piezas_declaradas = 5;
        $guia->save();
        $this->assertTrue($this->auditado('aereo_guias', $guia->id, 'modificar', $otro->id));
        $this->assertSame($otro->id, DB::table('aereo_guias')->where('id', $guia->id)->value('actualizado_por_id'));
        $this->assertSame($u->id, DB::table('aereo_guias')->where('id', $guia->id)->value('creado_por_id'));   // el creador no cambia

        $vuelo->refresh()->cambiarEstado('en_proceso', 'Inicio de la operacion');
        $this->assertTrue($this->auditado('aereo_vuelos', $vuelo->id, 'cambio_estado', $otro->id));
        $this->assertDatabaseHas('historial_estados', ['entidad' => 'vuelo', 'entidad_id' => $vuelo->id, 'usuario_id' => $otro->id, 'motivo' => 'Inicio de la operacion']);
        $this->assertSame($otro->id, DB::table('aereo_vuelos')->where('id', $vuelo->id)->value('actualizado_por_id'));
        $this->assertSame($u->id, DB::table('aereo_vuelos')->where('id', $vuelo->id)->value('creado_por_id'));
    }

    public function test_acciones_de_administracion_por_pantalla_dejan_rastro_con_autor(): void
    {
        $admin = $this->crearUsuario('administrador');
        $rol = Rol::where('codigo', 'operador')->value('id');

        $this->actingAs($admin)->post(route('usuarios.store'), ['nombre' => 'Nuevo', 'email' => 'nuevo@cargo.test', 'clave' => 'inicial-clave-123', 'roles' => [$rol]])->assertSessionHasNoErrors();
        $nuevo = \App\Modulos\Administracion\Modelos\Usuario::where('email', 'nuevo@cargo.test')->firstOrFail();
        $this->assertTrue($this->auditado('usuarios', $nuevo->id, 'crear', $admin->id));
        $this->assertSame($admin->id, DB::table('usuarios')->where('id', $nuevo->id)->value('creado_por_id'));
        $this->assertTrue(RegistroAuditoria::where('evento', 'asignar_rol')->where('usuario_id', $admin->id)->exists());      // el rol asignado

        $this->actingAs($admin)->post(route('roles.store'), ['codigo' => 'auditor', 'nombre' => 'Auditor', 'ambito' => 'interno'])->assertSessionHasNoErrors();
        $this->assertTrue($this->auditado('roles', Rol::where('codigo', 'auditor')->value('id'), 'crear', $admin->id));

        $p = \App\Modulos\Administracion\Modelos\Parametro::where('clave', 'aereo.factor_max_cobrable')->firstOrFail();
        $this->actingAs($admin)->put(route('parametros.update', $p), ['valor' => '7', 'motivo' => 'Ajuste de politica'])->assertSessionHasNoErrors();
        $this->assertTrue($this->auditado('parametros', $p->id, 'modificar', $admin->id));
        $this->assertSame($admin->id, DB::table('parametros')->where('id', $p->id)->value('actualizado_por_id'));

        $this->actingAs($admin)->post(route('estados.store', 'rol'), ['codigo' => 'en_revision', 'nombre' => 'En revision'])->assertSessionHasNoErrors();
        $this->assertTrue(RegistroAuditoria::where('evento', 'estado_creado')->where('usuario_id', $admin->id)->exists());
        $this->assertSame($admin->id, DB::table('estados')->where('entidad', 'rol')->where('codigo', 'en_revision')->value('creado_por_id'));
    }

    public function test_el_pivot_de_roles_y_permisos_tambien_registra_autor(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('roles.store'), ['codigo' => 'supervisor2', 'nombre' => 'Supervisor 2', 'ambito' => 'interno']);
        $rol = Rol::where('codigo', 'supervisor2')->firstOrFail();
        $this->actingAs($admin)->post(route('roles.permisos', $rol), ['permisos' => ['aereo.vuelos.ver']])->assertSessionHasNoErrors();

        $this->assertTrue(RegistroAuditoria::where('evento', 'otorgar_permiso')->where('usuario_id', $admin->id)->exists());
        $this->assertSame($admin->id, DB::table('rol_permiso')->where('rol_id', $rol->id)->value('creado_por_id'));
        $this->actingAs($admin)->post(route('roles.permisos', $rol), ['permisos' => []]);
        $this->assertSame($admin->id, DB::table('rol_permiso')->where('rol_id', $rol->id)->value('actualizado_por_id'));
    }

    public function test_un_acceso_denegado_tambien_queda_registrado(): void
    {
        $operador = $this->crearUsuario('operador');
        $this->actingAs($operador)->get(route('usuarios.index'))->assertForbidden();

        $fila = RegistroAuditoria::where('evento', 'acceso_denegado')->where('usuario_id', $operador->id)->latest('id')->first();
        $this->assertNotNull($fila, 'el intento sin permiso no quedo auditado');
        // En consola el campo `ruta` queda vacio por diseno; el detalle del intento va en los valores y siempre se guarda.
        $this->assertStringContainsString('administracion/usuarios', (string) ($fila->valores_nuevos['ruta'] ?? ''));
        $this->assertSame('administracion.usuarios.ver', $fila->valores_nuevos['permiso_requerido'] ?? null);
    }

    public function test_lo_que_hace_el_sistema_sin_usuario_queda_con_autor_vacio(): void
    {
        $v = $this->vuelo('AV999');      // sin usuario conectado: carga de sistema
        $this->assertNull(DB::table('aereo_vuelos')->where('id', $v->id)->value('creado_por_id'));
        $this->assertNull(RegistroAuditoria::where('entidad', 'aereo_vuelos')->where('entidad_id', $v->id)->where('evento', 'crear')->value('usuario_id'));
    }

    public function test_un_cambio_irrelevante_no_cambia_el_autor_de_la_ultima_modificacion(): void
    {
        $admin = $this->crearUsuario('administrador');
        $ope = $this->crearUsuario('operador');
        $this->actingAs($admin);
        $c = Cliente::create(['codigo' => 'X1', 'nombre' => 'Cliente X', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $c->nombre = 'Cliente X modificado';
        $c->save();
        $this->assertSame($admin->id, DB::table('clientes')->where('id', $c->id)->value('actualizado_por_id'));

        // El ingreso de un usuario actualiza `ultimo_acceso_en` (campo ignorado por la auditoria): no debe figurar como "modificado por".
        $this->post('/logout');
        $ope->forceFill(['ultimo_acceso_en' => now()])->save();
        $this->assertNotSame($ope->id, DB::table('usuarios')->where('id', $ope->id)->value('actualizado_por_id'));
    }
}
