<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Permiso;
use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Administracion\Modelos\Usuario;
use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Bulto;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Recepcion;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Aereo\Modelos\TipoCarga;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Tests\TestCase;

/**
 * PERFIL UNICO DE CLIENTE: un usuario externo es de UN cliente y no ve ni toca nada fuera de su informacion.
 * Mundo de prueba: clientes A y B; vuelo 1 con bookings de ambos, vuelo 2 solo de B.
 */
class AccesoClientesTest extends TestCase
{
    private Cliente $a;
    private Cliente $b;
    private Vuelo $v1;
    private Vuelo $v2;
    private Booking $bkA;
    private Booking $bkB1;
    private Booking $bkB2;
    private Guia $gA;
    private Guia $gB;
    private Recepcion $rA;
    private Recepcion $rB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = $this->cliente('CLIA', 'Cliente Alfa');
        $this->b = $this->cliente('CLIB', 'Cliente Beta');
        $this->v1 = $this->vuelo('AV111');
        $this->v2 = $this->vuelo('AV222');
        $this->bkA = $this->booking($this->v1, $this->a, 'REF-ALFA');
        $this->bkB1 = $this->booking($this->v1, $this->b, 'REF-BETA-1');
        $this->bkB2 = $this->booking($this->v2, $this->b, 'REF-BETA-2');
        $this->gA = $this->guia($this->bkA, '134-12345675');
        $this->gB = $this->guia($this->bkB1, '134-12345686');
        $this->rA = $this->recepcion($this->gA);
        $this->rB = $this->recepcion($this->gB);
    }

    private function cliente(string $codigo, string $nombre): Cliente
    {
        return Cliente::create(['codigo' => $codigo, 'nombre' => $nombre, 'estado_id' => Estado::idDe('cliente', 'activo')]);
    }

    private function vuelo(string $numero): Vuelo
    {
        $v = Vuelo::create([
            'aerolinea_id' => Aerolinea::firstOrCreate(['codigo_iata' => 'AV'], ['prefijo_awb' => '134', 'nombre' => 'Avianca', 'estado_id' => Estado::idDe('aerolinea', 'activo')])->id,
            'numero_vuelo' => $numero, 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'),
            'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'), 'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador'),
        ]);
        $v->cambiarEstado('abierto');

        return $v;
    }

    private function booking(Vuelo $v, Cliente $c, string $ref): Booking
    {
        return Booking::create(['vuelo_id' => $v->id, 'cliente_id' => $c->id, 'referencia' => $ref, 'tipo_booking_id' => TipoBooking::where('codigo', 'ecommerce')->value('id'), 'estado_id' => Estado::idDe('booking', 'solicitado')]);
    }

    private function guia(Booking $b, string $awb): Guia
    {
        return Guia::create(['booking_id' => $b->id, 'awb_normalizado' => $awb, 'piezas_declaradas' => 2, 'peso_bruto_kg' => 10, 'peso_cobrable_kg' => 12, 'estado_id' => Estado::idDe('guia', 'pendiente')]);
    }

    private function recepcion(Guia $g): Recepcion
    {
        $r = Recepcion::create(['guia_id' => $g->id, 'tipo_carga_id' => TipoCarga::where('codigo', 'loose')->value('id'), 'estado_id' => Estado::idDe('recepcion', 'pendiente_fisica')]);
        Bulto::create(['recepcion_id' => $r->id, 'numero_pieza' => 1, 'estado_id' => Estado::idDe('bulto', 'recibido')]);

        return $r;
    }

    /** Usuario externo del cliente con el rol 'cliente'. */
    private function externo(Cliente $c): Usuario
    {
        $u = Usuario::create(['nombre' => 'Externo ' . $c->codigo, 'email' => strtolower($c->codigo) . '@cliente.test', 'clave' => 'clave-de-prueba-1', 'cliente_id' => $c->id, 'estado_id' => Estado::idDe('usuario', 'activo')]);
        $u->asignarRol(Rol::where('codigo', 'cliente')->firstOrFail());

        return $u;
    }

    // ---------- Reglas de rol / usuario ----------

    public function test_un_rol_de_cliente_solo_admite_permisos_externos(): void
    {
        $rol = Rol::where('codigo', 'cliente')->firstOrFail();
        $this->assertSame('cliente', $rol->ambito);
        $this->assertThrows(fn () => $rol->otorgarPermiso(Permiso::where('codigo', 'aereo.guias.corregir')->firstOrFail()), OperacionNoPermitida::class);
        $this->assertThrows(fn () => $rol->otorgarPermiso(Permiso::where('codigo', 'administracion.usuarios.ver')->firstOrFail()), OperacionNoPermitida::class);

        $permisos = $rol->permisos()->wherePivot('estado_id', Estado::idDe('asignacion', 'activo'))->pluck('permisos.codigo')->all();
        $this->assertEqualsCanonicalizing(['aereo.vuelos.ver', 'aereo.bookings.ver', 'aereo.guias.ver', 'aereo.recepciones.ver', 'aereo.holds.ver', 'maestros.clientes.ver', 'portal.bookings.crear', 'portal.guias.crear', 'portal.guias.masivo', 'portal.documentos.subir'], $permisos);
    }

    public function test_el_ambito_del_rol_debe_coincidir_con_el_del_usuario(): void
    {
        $externo = $this->externo($this->a);
        $this->assertThrows(fn () => $externo->asignarRol(Rol::where('codigo', 'operador')->firstOrFail()), OperacionNoPermitida::class);

        $interno = $this->crearUsuario();
        $this->assertThrows(fn () => $interno->asignarRol(Rol::where('codigo', 'cliente')->firstOrFail()), OperacionNoPermitida::class);
    }

    public function test_el_admin_crea_usuarios_externos_con_validaciones_de_ambito(): void
    {
        $admin = $this->crearUsuario('administrador');
        $rolCliente = Rol::where('codigo', 'cliente')->value('id');
        $rolOperador = Rol::where('codigo', 'operador')->value('id');
        $base = ['nombre' => 'Nuevo', 'clave' => 'inicial-clave-123'];

        $this->actingAs($admin)->post(route('usuarios.store'), $base + ['email' => 'ok@cliente.test', 'cliente_id' => $this->a->id, 'roles' => [$rolCliente]])->assertSessionHasNoErrors();
        $u = Usuario::where('email', 'ok@cliente.test')->firstOrFail();
        $this->assertSame($this->a->id, $u->cliente_id);

        $this->actingAs($admin)->post(route('usuarios.store'), $base + ['email' => 'x1@cliente.test', 'cliente_id' => $this->a->id, 'roles' => [$rolOperador]])->assertSessionHasErrors('roles');
        $this->actingAs($admin)->post(route('usuarios.store'), $base + ['email' => 'x2@cliente.test', 'cliente_id' => $this->a->id, 'roles' => []])->assertSessionHasErrors('roles');
        $this->actingAs($admin)->post(route('usuarios.store'), $base + ['email' => 'x3@cliente.test', 'roles' => [$rolCliente]])->assertSessionHasErrors('roles');
        $this->assertSame(0, Usuario::whereIn('email', ['x1@cliente.test', 'x2@cliente.test', 'x3@cliente.test'])->count());
    }

    public function test_el_cliente_de_un_usuario_no_se_cambia_despues(): void
    {
        $admin = $this->crearUsuario('administrador');
        $u = $this->externo($this->a);
        $this->actingAs($admin)->put(route('usuarios.update', $u), ['nombre' => 'Otro nombre', 'email' => $u->email, 'cliente_id' => $this->b->id, 'roles' => [Rol::where('codigo', 'cliente')->value('id')]])->assertSessionHasNoErrors();
        $this->assertSame($this->a->id, $u->refresh()->cliente_id);
    }

    public function test_el_admin_puede_crear_un_rol_de_cliente_y_no_darle_permisos_internos(): void
    {
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->post(route('roles.store'), ['codigo' => 'cliente_vip', 'nombre' => 'Cliente VIP', 'ambito' => 'cliente'])->assertSessionHasNoErrors();
        $rol = Rol::where('codigo', 'cliente_vip')->firstOrFail();
        $this->assertSame('cliente', $rol->ambito);

        $this->actingAs($admin)->post(route('roles.permisos', $rol), ['permisos' => ['aereo.guias.corregir']])->assertSessionHasErrors('permisos');
        $this->actingAs($admin)->post(route('roles.permisos', $rol), ['permisos' => ['aereo.guias.ver']])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('roles.store'), ['codigo' => 'otro', 'nombre' => 'Otro', 'ambito' => 'inventado'])->assertSessionHasErrors('ambito');
    }

    // ---------- Aislamiento de datos ----------

    public function test_el_cliente_solo_ve_sus_bookings_guias_y_recepciones_en_los_listados(): void
    {
        $this->actingAs($this->externo($this->a));

        $this->get(route('aereo.bookings.index'))->assertOk()->assertSee('REF-ALFA')->assertDontSee('REF-BETA');
        $this->get(route('aereo.guias.index'))->assertOk()->assertSee('134-12345675')->assertDontSee('134-12345686');
        $this->get(route('aereo.recepciones.index'))->assertOk()->assertSee('#' . $this->rA->id)->assertDontSee('#' . $this->rB->id . ' ');
        $this->get(route('aereo.vuelos.index'))->assertOk()->assertSee('AV111')->assertDontSee('AV222');
    }

    public function test_los_ids_de_otro_cliente_dan_404_sin_revelar_que_existen(): void
    {
        $this->actingAs($this->externo($this->a));

        $this->get(route('aereo.bookings.show', $this->bkB1->id))->assertNotFound();
        $this->get(route('aereo.bookings.show', $this->bkB2->id))->assertNotFound();
        $this->get(route('aereo.guias.show', $this->gB->id))->assertNotFound();
        $this->get(route('aereo.recepciones.show', $this->rB->id))->assertNotFound();
        $this->get(route('aereo.vuelos.show', $this->v2->id))->assertNotFound();        // vuelo donde solo hay bookings de B
        $this->get(route('clientes.show', $this->b->id))->assertNotFound();
        $this->get(route('aereo.guias.index', ['vuelo_id' => $this->v2->id]))->assertOk()->assertDontSee('134-12345686');   // filtros tampoco filtran datos ajenos
    }

    public function test_el_vuelo_compartido_muestra_solo_los_bookings_del_cliente(): void
    {
        $this->actingAs($this->externo($this->a));
        $this->get(route('aereo.vuelos.show', $this->v1->id))->assertOk()->assertSee('REF-ALFA')->assertDontSee('REF-BETA-1');
    }

    public function test_lo_propio_si_se_puede_ver_completo(): void
    {
        $this->actingAs($this->externo($this->a));
        $this->get(route('aereo.bookings.show', $this->bkA->id))->assertOk()->assertSee('REF-ALFA');
        $this->get(route('aereo.guias.show', $this->gA->id))->assertOk()->assertSee('134-12345675');
        $this->get(route('aereo.recepciones.show', $this->rA->id))->assertOk();
        $this->get(route('clientes.show', $this->a->id))->assertOk()->assertSee('Cliente Alfa');
        $this->get(route('clientes.index'))->assertOk()->assertSee('Cliente Alfa')->assertDontSee('Cliente Beta');
    }

    public function test_el_panel_cuenta_solo_lo_del_cliente(): void
    {
        $this->actingAs($this->externo($this->a))->get(route('panel'))->assertOk()->assertSee('Cliente Alfa')->assertDontSee('REF-BETA');
        $this->assertSame(1, Guia::count());                    // para el cliente conectado, el universo es su informacion
        $this->assertSame(1, Booking::count());
    }

    public function test_el_personal_interno_sigue_viendo_todo(): void
    {
        $this->actingAs($this->crearUsuario('administrador'));
        $this->assertSame(3, Booking::count());
        $this->assertSame(2, Guia::count());
        $this->get(route('aereo.guias.index'))->assertSee('134-12345675')->assertSee('134-12345686');
    }

    public function test_sin_usuario_conectado_no_hay_filtro(): void
    {
        $this->assertSame(3, Booking::count());     // consola, seeders y procesos del sistema
    }

    // ---------- Lo que un cliente NO puede hacer ----------

    public function test_el_cliente_no_entra_a_ninguna_pantalla_interna(): void
    {
        $this->actingAs($this->externo($this->a));
        foreach (['usuarios.index', 'roles.index', 'auditoria.index', 'parametros.index', 'numeraciones.index', 'estados.index', 'puntos_no_retorno.index', 'aerolineas.index', 'aeropuertos.index', 'tipos_booking.index', 'aereo.vuelos.create'] as $ruta) {
            $this->get(route($ruta))->assertForbidden();
        }
        $this->get(route('correcciones.show', ['guia', $this->gA->id]))->assertForbidden();
        $this->get(route('auditoria.registro', ['aereo_guias', $this->gA->id]))->assertForbidden();
        $this->get(route('aereo.clientes.config', $this->a->id))->assertForbidden();
    }

    public function test_el_cliente_no_puede_modificar_nada_ni_siquiera_lo_propio(): void
    {
        $estadoAntes = Guia::withoutGlobalScopes()->find($this->gA->id)->estado_id;   // leido de la base (el objeto en memoria quedo viejo)
        $this->actingAs($this->externo($this->a));
        $this->post(route('aereo.guias.accion', $this->gA->id), ['accion' => 'cancelar', 'motivo' => 'x'])->assertForbidden();
        $this->post(route('aereo.bookings.accion', $this->bkA->id), ['accion' => 'cancelar', 'motivo' => 'x'])->assertForbidden();
        $this->put(route('aereo.guias.update', $this->gA->id), ['piezas_declaradas' => 99])->assertForbidden();
        $this->post(route('correcciones.aplicar', ['guia', $this->gA->id]), ['piezas_declaradas' => 99, 'motivo' => 'Motivo largo suficiente'])->assertForbidden();
        $this->post(route('clientes.contactos.store', $this->a->id), ['nombre' => 'X', 'tipo' => 'otro', 'email' => 'x@x.test'])->assertForbidden();
        $this->post(route('aereo.recepciones.bultos', $this->rA->id), ['numero_inicial' => 2, 'cantidad' => 1])->assertForbidden();

        $this->assertSame($estadoAntes, $this->gA->refresh()->estado_id);   // sin cambios
        $this->assertSame(2, $this->gA->piezas_declaradas);
    }

    public function test_el_cliente_tampoco_puede_actuar_sobre_lo_ajeno_aunque_adivine_el_id(): void
    {
        $estadoAntes = Guia::withoutGlobalScopes()->find($this->gB->id)->estado_id;
        $this->actingAs($this->externo($this->a));
        // Un id ajeno ni siquiera "existe" para el cliente: 404 (no 403), asi no se revela que existe.
        $this->post(route('aereo.guias.accion', $this->gB->id), ['accion' => 'cancelar', 'motivo' => 'x'])->assertNotFound();
        $this->assertSame($estadoAntes, \App\Modulos\Aereo\Modelos\Guia::withoutGlobalScopes()->find($this->gB->id)->estado_id);
    }

    public function test_el_cliente_no_ve_los_motivos_internos_del_historial(): void
    {
        $this->gA->cambiarEstado('cancelada', 'Motivo interno confidencial de operaciones');
        $this->actingAs($this->externo($this->a))->get(route('aereo.guias.show', $this->gA->id))->assertOk()->assertDontSee('Motivo interno confidencial');
        $this->actingAs($this->crearUsuario('administrador'))->get(route('aereo.guias.show', $this->gA->id))->assertSee('Motivo interno confidencial');
    }

    public function test_cliente_inactivo_o_bloqueado_no_ingresa(): void
    {
        $u = $this->externo($this->a);
        $u->cambiarEstado('inactivo', 'prueba');
        $this->post('/login', ['email' => $u->email, 'clave' => 'clave-de-prueba-1'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
