<?php

namespace Tests\Feature;

use App\Modulos\Administracion\Modelos\Permiso;
use App\Modulos\Administracion\Modelos\Rol;
use App\Modulos\Aereo\Modelos\Uld;
use App\Modulos\Aereo\Modelos\UldTipo;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Correcciones\Correccion;
use App\Nucleo\Correcciones\ServicioCorrecciones;
use App\Nucleo\Estados\Estado;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** MANTENIMIENTO AMPLIADO: almacen, Avianca, transporte, liquidaciones, ULD, DO y K9 tambien se corrigen con motivo, permisos y puntos de no retorno. */
class MantenimientoAmpliadoTest extends TestCase
{
    /** Entidades que se sumaron al aereo original. */
    private const NUEVAS = ['recibo', 'recibo_linea', 'despacho', 'servicio_orden', 'servicio_entrega', 'alm_liquidacion', 'srv_liquidacion', 'avi_vuelo', 'avi_guia', 'avi_pallet_tag', 'avi_liquidacion',
        'trp_factura', 'trp_llegada', 'orden_entrega', 'uld', 'uld_devolucion', 'k9_factura', 'liquidacion_aerea'];

    public function test_cada_entidad_nueva_tiene_definicion_completa_permisos_reglas_y_ficha(): void
    {
        $rol = Rol::where('codigo', 'mantenimiento')->firstOrFail();
        foreach (self::NUEVAS as $e) {
            $d = ServicioCorrecciones::definicion($e);
            $this->assertNotEmpty($d['campos'], $e);
            foreach ($d['campos'] as $campo => $cfg) {
                $this->assertArrayHasKey('reglas', $cfg, "$e.$campo");
                $this->assertArrayHasKey('tipo', $cfg, "$e.$campo");
            }
            foreach (['permiso_corregir', 'permiso_forzar'] as $p) {
                $perm = Permiso::where('codigo', $d[$p])->first();
                $this->assertNotNull($perm, "{$e}: falta el permiso {$d[$p]}");
                $this->assertTrue($rol->permisos()->where('permisos.id', $perm->id)->exists(), "{$e}: el rol mantenimiento no tiene {$d[$p]}");
            }
            $this->assertTrue(Route::has($d['ruta_ficha']), "{$e}: ruta {$d['ruta_ficha']}");
            $this->assertGreaterThan(0, \App\Nucleo\Correcciones\PuntoNoRetorno::where('entidad_objetivo', $e)->count(), "{$e}: sin puntos de no retorno");
        }
    }

    public function test_recibo_se_corrige_y_se_bloquea_al_despacharse(): void
    {
        $admin = $this->crearUsuario('administrador');
        $c = Cliente::create(['codigo' => 'MAN1', 'nombre' => 'Cliente mant', 'estado_id' => Estado::idDe('cliente', 'activo')]);
        $this->actingAs($admin)->post(route('almacen.recibos.store'), ['cliente_id' => $c->id, 'tipo_carga' => 'LOC', 'po_numero' => 'PO-1', 'piezas_declaradas' => 3])->assertSessionHas('ok');
        $r = Recibo::latest('id')->firstOrFail();
        $this->actingAs($admin)->post(route('almacen.recibos.linea', $r->id), ['embalaje' => 'SKID', 'cantidad' => 2, 'peso_kg' => 100])->assertSessionHas('ok');
        $linea = $r->lineas()->first();
        $this->actingAs($admin)->post(route('correcciones.aplicar', ['recibo_linea', $linea->id]), ['peso_kg' => 150, 'motivo' => 'Pesaje corregido en bodega'])->assertSessionHasNoErrors();
        $this->assertSame('150.000', $r->fresh()->total_peso_kg);                          // los totales del recibo se recalculan
        $this->actingAs($admin)->post(route('correcciones.aplicar', ['recibo', $r->id]), ['po_numero' => 'PO-2', 'motivo' => 'PO mal cargada al recibir'])->assertSessionHasNoErrors();
        $this->assertSame('PO-2', $r->fresh()->po_numero);
        $this->assertSame(2, Correccion::whereIn('entidad', ['recibo', 'recibo_linea'])->count());
        $r->forzarEstado('despachado', 'Prueba de bloqueo');
        $this->actingAs($admin)->post(route('correcciones.aplicar', ['recibo', $r->id]), ['po_numero' => 'PO-3', 'motivo' => 'Intento tardío de cambio'])->assertSessionHasErrors();
        $this->assertSame('PO-2', $r->fresh()->po_numero);
    }

    public function test_uld_cerrada_no_se_corrige_y_el_buscador_la_encuentra(): void
    {
        $admin = $this->crearUsuario('administrador');
        $a = Aerolinea::firstOrCreate(['codigo_iata' => 'MQ'], ['prefijo_awb' => '555', 'nombre' => 'Mant Air', 'estado_id' => Estado::idDe('aerolinea', 'activo')]);
        $v = Vuelo::create(['aerolinea_id' => $a->id, 'numero_vuelo' => 'MQ100', 'origen_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'MIA')->value('id'), 'destino_aeropuerto_id' => Aeropuerto::where('codigo_iata', 'BOG')->value('id'),
            'salida_programada' => now()->addDay(), 'estado_id' => Estado::idDe('vuelo', 'borrador')]);
        $v->cambiarEstado('abierto');
        $t = UldTipo::create(['codigo' => 'AKE', 'cubierta' => 'LD', 'tara_kg' => 80, 'peso_maximo_kg' => 1500, 'estado_id' => Estado::idDe('uld_tipo', 'activo')]);
        $u = Uld::create(['vuelo_id' => $v->id, 'uld_tipo_id' => $t->id, 'numero' => 'AKE12345MQ', 'estado_id' => Estado::idDe('uld', 'abierta')]);
        $this->actingAs($admin)->post(route('correcciones.aplicar', ['uld', $u->id]), ['destino' => 'BOG', 'motivo' => 'Destino mal cargado'])->assertSessionHasNoErrors();
        $this->assertSame('BOG', $u->fresh()->destino);
        $this->actingAs($this->crearUsuario('mantenimiento'))->get(route('mantenimiento.index', ['q' => 'AKE12345']))->assertOk()->assertSee('ULD AKE12345MQ');
        $u->cambiarEstado('cerrada');
        $this->actingAs($admin)->post(route('correcciones.aplicar', ['uld', $u->id]), ['destino' => 'MIA', 'motivo' => 'Cambio tardío de destino'])->assertSessionHasErrors();
        $this->assertSame('BOG', $u->fresh()->destino);
    }
}
