<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DEL TARIFARIO Y LA LIQUIDACION DE SERVICIOS DE BODEGA: 23 conceptos con minimos, 4 excepciones por cliente, 79 liquidaciones
 * (facturas WS-INV-n) con sus 123 lineas y 176 cargos por orden. Estados de cargo: pending/invoiced/paid/invalidated -> pendiente/liquidado/
 * pagado/anulado. Estados de liquidacion: draft/issued/paid/void -> borrador/emitida/pagada/anulada. No se copian correos ni direcciones.
 */
class ConciliaServiciosTarifario
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Tarifario, excepciones, liquidaciones, lineas y cargos (en ese orden). */
    public function ejecutar(): void
    {
        $this->tarifas();
        $this->excepciones();
        $this->liquidaciones();
        $this->lineas();
        $this->cargos();
    }

    /** Mapa nombre de cliente -> id (sin distinguir mayusculas). */
    private function clientes(): array
    {
        return DB::table('clientes')->get(['id', 'nombre'])->mapWithKeys(fn ($c) => [mb_strtolower(trim($c->nombre)) => $c->id])->all();
    }

    /** Conceptos del tarifario de servicios, con minimo, dias libres y recargos (los dos ultimos sin confirmar como se aplican). */
    private function tarifas(): void
    {
        $hechas = $this->ctx->mapaDe('alm_servicio_tarifas');
        $ev = ['reception' => 'recepcion', 'dispatch' => 'despacho', 'optional' => 'opcional', 'manual' => 'manual'];
        $filas = [];
        foreach (DB::table('bodega_tarifa_tarifario')->orderBy('id')->get() as $t) {
            if (isset($hechas[$t->id_origen])) {
                continue;
            }
            $filas[] = ['nombre' => mb_substr($t->nombre, 0, 80), 'evento' => $ev[$t->facturacion_event] ?? null, 'servicio_tipo' => $t->servicio_tipo, 'modo_carga' => $t->cargo_modo ?: 'ALL', 'unidad' => $t->unidad,
                'precio' => $t->precio, 'moneda' => $t->moneda ?: 'USD', 'minimo_cargo' => $t->minimo_cargo, 'free_dias' => $t->free_dias, 'overage_precio' => $t->overage_precio, 'cycle_dias' => $t->cycle_dias,
                'recargo_parada_extra' => $t->extra_stop_recargo, 'observaciones' => $t->remarks ? mb_substr($t->remarks, 0, 160) : null, 'orden' => (int) $t->sort_orden,
                'estado_id' => $this->ctx->estado('alm_srv_tarifa', $t->activo ? 'activa' : 'inactiva'), 'origen_id' => $t->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_servicio_tarifas', $filas);
    }

    /** Excepciones de precio y minimo por cliente. */
    private function excepciones(): void
    {
        $hechas = $this->ctx->mapaDe('alm_servicio_tarifas_cliente');
        $tarifas = $this->ctx->mapaDe('alm_servicio_tarifas');
        $origenDe = DB::table('bodega_tarifa_tarifario')->pluck('id_origen', 'id');
        $clientes = $this->clientes();
        $filas = [];
        foreach (DB::table('bodega_cliente_tarifa_excepciones')->orderBy('id')->get() as $x) {
            $cli = $clientes[mb_strtolower(trim((string) $x->cliente_nombre))] ?? null;
            $tar = $tarifas[$origenDe[$x->tarifa_id] ?? ''] ?? null;
            if (isset($hechas[$x->id_origen])) {
                continue;
            }
            if (! $cli || ! $tar) {
                $this->ctx->pendiente('alm_srv_tarifa_cliente', $x->id_origen, 'sin_cliente_o_tarifa', "Excepcion de {$x->cliente_nombre} / {$x->tarifa_nombre}.");
                continue;
            }
            $filas[] = ['cliente_id' => $cli, 'tarifa_id' => $tar, 'precio' => $x->precio, 'minimo_cargo' => $x->minimo_cargo, 'estado_id' => $this->ctx->estado('alm_srv_tarifa_cliente', $x->activo ? 'activa' : 'inactiva'),
                'origen_id' => $x->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_servicio_tarifas_cliente', $filas);
    }

    /** Las 79 liquidaciones, con su orden de servicio, plazos y cobro. */
    private function liquidaciones(): void
    {
        $hechas = $this->ctx->mapaDe('alm_servicio_liquidaciones');
        $ordenes = $this->ctx->mapaDe('alm_servicio_ordenes');
        $clientes = $this->clientes();
        $estados = ['draft' => 'borrador', 'issued' => 'emitida', 'paid' => 'pagada', 'void' => 'anulada'];
        $dia = fn (?string $f) => $f ? mb_substr($f, 0, 10) : null;
        $filas = [];
        foreach (DB::table('bodega_facturas')->orderBy('id')->get() as $f) {
            if (isset($hechas[$f->id_origen])) {
                continue;
            }
            $e = $estados[$f->estado] ?? 'borrador';
            $filas[] = ['numero' => $f->factura_numero, 'orden_id' => $ordenes[$f->so_id_origen] ?? null, 'cliente_id' => $clientes[mb_strtolower(trim((string) $f->cliente_nombre))] ?? null,
                'referencia' => $f->reference ? mb_substr($f->reference, 0, 160) : null, 'awb_numero' => $f->awb_numero ? mb_substr($f->awb_numero, 0, 40) : null, 'po_numero' => $f->po_numero ? mb_substr($f->po_numero, 0, 80) : null,
                'subtotal' => (float) $f->subtotal, 'descuento' => (float) $f->descuento, 'total' => (float) $f->total, 'moneda' => $f->moneda ?: 'USD', 'plazo_etiqueta' => $f->pago_plazo, 'plazo_dias' => $f->pago_plazo_dias,
                'emitida_el' => $dia($f->emitido_en), 'vence_el' => $dia($f->vencimiento_fecha), 'pagada_el' => $dia($f->pagado_en),
                'motivo_anulacion' => $e === 'anulada' ? ($f->anulado_motivo ?: 'Anulada en la referencia (sin motivo)') : null, 'estado_id' => $this->ctx->estado('alm_srv_liquidacion', $e),
                'origen_id' => $f->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_servicio_liquidaciones', $filas, 100);
    }

    /** Lineas de cada liquidacion (clave de origen: padre-fila). */
    private function lineas(): void
    {
        $hechas = $this->ctx->mapaDe('alm_servicio_liquidacion_lineas');
        $liqs = $this->ctx->mapaDe('alm_servicio_liquidaciones');
        $origenDe = DB::table('bodega_facturas')->pluck('id_origen', 'id');
        $filas = [];
        foreach (DB::table('bodega_facturas_cargos')->orderBy('id')->get() as $l) {
            $k = $l->padre_id . '-' . $l->id;
            if (isset($hechas[$k]) || ! ($liq = $liqs[$origenDe[$l->padre_id] ?? ''] ?? null)) {
                continue;
            }
            $filas[] = ['liquidacion_id' => $liq, 'servicio_tipo' => $l->servicio_tipo, 'descripcion' => $l->descripcion ? mb_substr($l->descripcion, 0, 255) : null, 'cantidad' => $l->cantidad, 'unidad' => $l->unidad,
                'precio' => $l->precio, 'monto' => (float) $l->monto, 'almacenaje_dias' => $l->almacenaje_dias, 'estado_id' => $this->ctx->estado('alm_srv_liq_linea', 'vigente'),
                'origen_id' => $k, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_servicio_liquidacion_lineas', $filas, 200);
    }

    /** Cargos por orden de servicio, con su estado y la liquidacion donde quedaron. */
    private function cargos(): void
    {
        $hechas = $this->ctx->mapaDe('alm_servicio_cargos');
        $ordenes = $this->ctx->mapaDe('alm_servicio_ordenes');
        $liqs = $this->ctx->mapaDe('alm_servicio_liquidaciones');
        $tarifas = $this->ctx->mapaDe('alm_servicio_tarifas');
        $tarifaOrigen = DB::table('bodega_tarifa_tarifario')->pluck('id_origen', 'id');
        $clientes = $this->clientes();
        $estados = ['pending' => 'pendiente', 'invoiced' => 'liquidado', 'paid' => 'pagado', 'invalidated' => 'anulado'];
        $filas = [];
        foreach (DB::table('bodega_facturacion_cargos')->orderBy('id')->get() as $c) {
            if (isset($hechas[$c->id_origen])) {
                continue;
            }
            $cli = $clientes[mb_strtolower(trim((string) $c->cliente_nombre))] ?? null;
            $cli ??= DB::table("alm_servicio_ordenes")->where("origen_id", $c->so_id_origen)->value("cliente_id");   // nombre legal distinto del comercial
            if (! $cli) {
                $this->ctx->pendiente('alm_srv_cargo', $c->id_origen, 'cliente_no_encontrado', "Cargo de {$c->cliente_nombre}: cliente no esta en clientes.");
                continue;
            }
            $e = $estados[$c->estado] ?? 'pendiente';
            $filas[] = ['orden_id' => $ordenes[$c->so_id_origen] ?? null, 'cliente_id' => $cli, 'tarifa_id' => $tarifas[$tarifaOrigen[$c->tarifa_id] ?? ''] ?? null, 'liquidacion_id' => $liqs[$c->factura_id_origen] ?? null,
                'servicio_tipo' => $c->servicio_tipo, 'descripcion' => $c->descripcion ? mb_substr($c->descripcion, 0, 255) : null, 'detalle' => $c->detail ? mb_substr($c->detail, 0, 160) : null,
                'unidad' => $c->tarifa_unidad, 'cantidad' => (float) $c->cantidad, 'precio' => (float) $c->tarifa_precio, 'monto' => (float) $c->monto, 'moneda' => $c->moneda ?: 'USD',
                'manual' => $c->servicio_tipo === 'manual', 'awb_numero' => $c->awb_numero ? mb_substr($c->awb_numero, 0, 40) : null, 'po_numero' => $c->po_numero ? mb_substr($c->po_numero, 0, 80) : null,
                'almacenaje_dias' => $c->almacenaje_dias, 'motivo_anulacion' => $e === 'anulado' ? 'Invalidado en la referencia (el motivo no se registraba)' : null,
                'estado_id' => $this->ctx->estado('alm_srv_cargo', $e), 'origen_id' => $c->id_origen, 'created_at' => now(), 'updated_at' => now()];
        }
        $this->ctx->insertar('alm_servicio_cargos', $filas, 200);
    }
}
