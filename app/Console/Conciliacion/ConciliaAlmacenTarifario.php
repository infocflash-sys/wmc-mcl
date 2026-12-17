<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DEL TARIFARIO Y LA LIQUIDACION DE ALMACEN: los 32 conceptos del tarifario, los 4 precios por cliente, las 2 configuraciones de
 * cobro, los 1.045 cargos y las 106 liquidaciones (facturas MCL-n). En la referencia casi todos los cargos siguen pendientes y las facturas
 * por despacho no enlazan con sus cargos (cargo_ids vacio): solo se enlazan los 4 cargos con factura explicita. Estados: pending -> pendiente,
 * invoiced -> liquidado; generated -> borrador, sent -> emitida, voided -> anulada.
 */
class ConciliaAlmacenTarifario
{
    private const EVENTOS = ['reception' => 'recepcion', 'dispatch' => 'despacho', 'optional' => 'opcional', 'manual' => 'manual'];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Tarifario, precios por cliente, configuracion, liquidaciones y cargos (en ese orden). */
    public function ejecutar(): void
    {
        $this->tarifas();
        $this->tarifasCliente();
        $this->config();
        $this->liquidaciones();
        $this->cargos();
    }

    /** Mapa nombre de cliente -> id (sin distinguir mayusculas). */
    private function clientes(): array
    {
        return DB::table('clientes')->get(['id', 'nombre'])->mapWithKeys(fn ($c) => [mb_strtolower(trim($c->nombre)) => $c->id])->all();
    }

    /** Conceptos del tarifario de lista. */
    private function tarifas(): void
    {
        $hechas = $this->ctx->mapaDe('alm_tarifas');
        $filas = [];
        foreach (DB::table('almacen_tarifa_tarifario')->orderBy('id')->get() as $t) {
            if (isset($hechas[$t->id_origen])) {
                continue;
            }
            $filas[] = ['nombre' => mb_substr($t->nombre, 0, 80), 'evento' => self::EVENTOS[$t->facturacion_event] ?? 'manual', 'unidad' => $t->unidad, 'precio' => $t->precio, 'moneda' => $t->moneda ?: 'USD',
                'cargo_tipo' => $t->cargo_tipo, 'contenedor_tamano' => $t->contenedor_tamano, 'loading_tipo' => $t->loading_tipo, 'observaciones' => $t->remarks ? mb_substr($t->remarks, 0, 160) : null,
                'orden' => (int) $t->sort_orden, 'estado_id' => $this->ctx->estado('alm_tarifa', $t->activo ? 'activa' : 'inactiva'), 'origen_id' => $t->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_tarifas', $filas);
    }

    /** Precios propios de cada cliente (enlazan con el concepto de lista por su id de origen). */
    private function tarifasCliente(): void
    {
        $hechas = $this->ctx->mapaDe('alm_tarifas_cliente');
        $tarifas = $this->ctx->mapaDe('alm_tarifas');
        $origenDe = DB::table('almacen_tarifa_tarifario')->pluck('id_origen', 'id');
        $clientes = $this->clientes();
        $filas = [];
        foreach (DB::table('almacen_cliente_facturacion_tarifas')->orderBy('id')->get() as $t) {
            $cli = $clientes[mb_strtolower(trim((string) $t->cliente_nombre))] ?? null;
            if (isset($hechas[$t->id_origen])) {
                continue;
            }
            if (! $cli) {
                $this->ctx->pendiente('alm_tarifa_cliente', $t->id_origen, 'cliente_no_encontrado', "Cliente {$t->cliente_nombre} no esta en clientes.");
                continue;
            }
            $filas[] = ['cliente_id' => $cli, 'tarifa_id' => $tarifas[$origenDe[$t->tarifa_id] ?? ''] ?? null, 'nombre' => mb_substr((string) $t->tarifa_nombre, 0, 80), 'evento' => self::EVENTOS[$t->facturacion_event] ?? 'manual',
                'unidad' => $t->unidad, 'precio' => $t->precio, 'cargo_tipo' => $t->cargo_tipo, 'observaciones' => $t->remarks ? mb_substr($t->remarks, 0, 160) : null, 'personalizada' => (bool) $t->is_custom,
                'estado_id' => $this->ctx->estado('alm_tarifa_cliente', $t->activo ? 'activa' : 'inactiva'), 'origen_id' => $t->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_tarifas_cliente', $filas);
    }

    /** Las 2 configuraciones de cobro; su id de origen es el del cliente (si no se reconoce, queda como general). */
    private function config(): void
    {
        $hechas = $this->ctx->mapaDe('alm_config_facturacion');
        $porOrigen = DB::table("almacen_clientes")->get(["id_origen", "nombre"])->mapWithKeys(fn ($c) => [$c->id_origen => DB::table("clientes")->whereRaw("lower(nombre) = ?", [mb_strtolower(trim($c->nombre))])->value("id")])->all();   // el id de la configuracion es el del cliente en la referencia
        $filas = [];
        foreach (DB::table('almacen_cliente_facturacion_config')->orderBy('id')->get() as $c) {
            if (isset($hechas[$c->id_origen])) {
                // Corrige configuraciones ya cargadas sin cliente (la primera version no resolvia el cliente).
                ($porOrigen[$c->id_origen] ?? null) && DB::table("alm_config_facturacion")->where("origen_id", $c->id_origen)->whereNull("cliente_id")->update(["cliente_id" => $porOrigen[$c->id_origen]]);
                continue;
            }
            $filas[] = ['cliente_id' => $porOrigen[$c->id_origen] ?? null, 'inout_logic' => $c->inout_logic ?: 'cbm_only', 'free_dias_loc' => $c->free_dias_loc, 'free_dias_bond' => $c->free_dias_bond,
                'estado_id' => $this->ctx->estado('alm_config_facturacion', 'activa'), 'origen_id' => $c->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_config_facturacion', $filas);
    }

    /** Las liquidaciones por despacho. */
    private function liquidaciones(): void
    {
        $hechas = $this->ctx->mapaDe('alm_liquidaciones');
        $despachos = $this->ctx->mapaDe('alm_despachos');
        $despachoOrigen = DB::table('almacen_despachos')->pluck('id_origen', 'id');
        $clientes = $this->clientes();
        $estados = ['generated' => 'borrador', 'sent' => 'emitida', 'voided' => 'anulada'];
        $filas = [];
        foreach (DB::table('almacen_facturas')->orderBy('id')->get() as $f) {
            if (isset($hechas[$f->id_origen])) {
                continue;
            }
            $e = $estados[$f->estado] ?? 'borrador';
            $filas[] = ['numero' => $f->factura_numero, 'despacho_id' => $despachos[$despachoOrigen[$f->despacho_id] ?? ''] ?? null, 'cliente_id' => $clientes[mb_strtolower(trim((string) $f->cliente_nombre))] ?? null,
                'booking_numero' => $f->booking_numero ? mb_substr($f->booking_numero, 0, 40) : null, 'contenedor_numero' => $f->contenedor_numero ? mb_substr($f->contenedor_numero, 0, 30) : null,
                'referencia' => $f->reference ? mb_substr($f->reference, 0, 160) : null, 'origen_tipo' => $f->fuente === 'manual' ? 'manual' : 'despacho', 'subtotal' => (float) $f->subtotal,
                'ajuste_monto' => (float) $f->ajuste_monto, 'descuento_monto' => (float) $f->descuento_monto, 'impuesto' => (float) $f->impuesto, 'total' => (float) $f->total, 'moneda' => $f->moneda ?: 'USD',
                'plazo_dias' => $f->pago_plazo_dias, 'emitida_el' => $e === 'emitida' && $f->fecha ? mb_substr($f->fecha, 0, 10) : null, 'vence_el' => $f->vencimiento_fecha ? mb_substr($f->vencimiento_fecha, 0, 10) : null,
                'motivo_anulacion' => $e === 'anulada' ? 'Anulada en la referencia (el motivo no se registraba)' : null, 'estado_id' => $this->ctx->estado('alm_liquidacion', $e),
                'origen_id' => $f->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_liquidaciones', $filas, 100);
    }

    /** Los cargos por recibo o despacho; los 4 con factura explicita quedan enlazados a su liquidacion. */
    private function cargos(): void
    {
        $hechas = $this->ctx->mapaDe('alm_cargos');
        $recibos = $this->ctx->mapaDe('alm_recibos');
        $despachos = $this->ctx->mapaDe('alm_despachos');
        $tarifas = $this->ctx->mapaDe('alm_tarifas');
        $tarifaOrigen = DB::table('almacen_tarifa_tarifario')->pluck('id_origen', 'id');
        $liqs = DB::table('alm_liquidaciones')->pluck('id', 'numero');
        $clientes = $this->clientes();
        $filas = [];
        foreach (DB::table('almacen_facturacion_cargos')->orderBy('id')->get() as $c) {
            if (isset($hechas[$c->id_origen])) {
                continue;
            }
            $cli = $clientes[mb_strtolower(trim((string) $c->cliente_nombre))] ?? null;
            $cli ??= DB::table("alm_recibos")->where("origen_id", $c->wr_id_origen)->value("cliente_id") ?? DB::table("alm_liquidaciones")->where("numero", $c->factura_numero)->value("cliente_id");   // nombre legal distinto del comercial
            if (! $cli) {
                $this->ctx->pendiente('alm_cargo', $c->id_origen, 'cliente_no_encontrado', "Cargo de {$c->cliente_nombre}: cliente no esta en clientes.");
                continue;
            }
            $facturado = $c->estado_id_origen === 'invoiced';
            $filas[] = ['cliente_id' => $cli, 'recibo_id' => $recibos[$c->wr_id_origen] ?? null, 'despacho_id' => $despachos[$c->despacho_id_origen] ?? null, 'liquidacion_id' => $liqs[$c->factura_numero] ?? null,
                'tarifa_id' => $tarifas[$tarifaOrigen[$c->tarifa_id] ?? ''] ?? null, 'evento' => self::EVENTOS[$c->facturacion_event] ?? 'manual', 'nombre' => mb_substr((string) $c->cargo_nombre, 0, 160),
                'unidad' => $c->unidad, 'cantidad' => (float) $c->cantidad, 'precio' => (float) $c->unidad_precio, 'total' => (float) $c->total, 'moneda' => $c->moneda ?: 'USD', 'cargo_tipo' => $c->cargo_tipo,
                'manual' => (bool) $c->manual || $c->facturacion_event === 'manual', 'descripcion' => $c->descripcion ? mb_substr($c->descripcion, 0, 255) : null,
                'estado_id' => $this->ctx->estado('alm_cargo', $facturado ? 'liquidado' : 'pendiente'), 'origen_id' => $c->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_cargos', $filas, 200);
    }
}
