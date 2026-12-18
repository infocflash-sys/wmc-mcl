<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE LIQUIDACIONES AEREAS: pasa las 659 "facturas" de la referencia (`fact_facturas`: 634 generated, 25 voided) y su nota de
 * credito a `aereo_liquidaciones` / `aereo_notas_credito`, y enlaza cada cargo con su liquidacion (los de las anuladas no se enlazan: ya
 * volvieron a otra liquidacion o a pendiente). generated -> emitida (cobrada si trae fecha de cobro, que en la referencia no ocurre);
 * voided -> anulada. Una anulada cuyo mismo cliente+vuelo tiene otra liquidacion posterior vigente queda como "reemplazada" por ella.
 * Idempotente por `origen_id`.
 */
class ConciliaLiquidacionesAereas
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Corre las etapas. */
    public function ejecutar(): void
    {
        $this->liquidaciones();
        $this->reemplazos();
        $this->notasCredito();
    }

    /** Hora sin zona ("2026-06-18 02:14:03.468") a datetime de 19 caracteres, o null. */
    private function hora(?string $t): ?string
    {
        return $t ? substr(str_replace('T', ' ', $t), 0, 19) : null;
    }

    /** Liquidaciones historicas con su cliente, vuelo y totales; luego el enlace de sus cargos. */
    private function liquidaciones(): void
    {
        $hechas = $this->ctx->mapaDe('aereo_liquidaciones');
        $porNombre = DB::table('clientes')->get(['id', 'nombre'])->mapWithKeys(fn ($c) => [mb_strtolower(trim($c->nombre)) => $c->id])->all();
        $porFirebase = DB::table('clientes_firebase')->pluck('id_origen', 'id')->all();
        $porOrigen = DB::table('clientes')->whereNotNull('origen_id')->pluck('id', 'origen_id')->all();
        $vuelos = DB::table('aereo_vuelos')->whereNotNull('origen_id')->pluck('id', 'origen_id')->all();
        $filas = [];
        foreach (DB::table('fact_facturas')->orderBy('id')->get() as $f) {
            if (isset($hechas[$f->id_origen])) {
                continue;
            }
            $cliente = $porNombre[mb_strtolower(trim((string) $f->cliente_nombre))] ?? $porOrigen[$porFirebase[$f->cliente_id] ?? ''] ?? null;
            if (! $cliente) {
                $this->ctx->pendiente('aereo_liquidacion', $f->id_origen, 'cliente_no_encontrado', "Factura {$f->factura_numero} de {$f->cliente_nombre}.");
                continue;
            }
            $estado = $f->estado === 'voided' ? 'anulada' : ($f->pagado_en ? 'cobrada' : 'emitida');
            $filas[] = ['numero' => $f->factura_numero, 'cliente_id' => $cliente, 'vuelo_id' => $vuelos[$f->vuelo_id_origen] ?? null, 'vuelo_numero' => $f->vuelo_numero ? mb_substr($f->vuelo_numero, 0, 30) : null,
                'aerolinea' => $f->aerolinea ? mb_substr($f->aerolinea, 0, 80) : null, 'facturar_a_nombre' => $f->facturar_hasta_nombre ? mb_substr($f->facturar_hasta_nombre, 0, 160) : null,
                'facturar_a_direccion' => $f->facturar_hasta_direccion ? mb_substr($f->facturar_hasta_direccion, 0, 255) : null, 'cuenta_numero' => $f->cuenta_numero ? mb_substr($f->cuenta_numero, 0, 30) : null,
                'referencia' => $f->reference ? mb_substr($f->reference, 0, 160) : null, 'subtotal' => $f->subtotal ?? 0, 'impuesto' => $f->impuesto ?? 0, 'ajuste_clase' => $f->ajuste_clase ? mb_substr($f->ajuste_clase, 0, 20) : null,
                'ajuste_valor' => $f->ajuste_value ?? 0, 'ajuste_monto' => $f->ajuste_monto ?? 0, 'ajuste_nota' => $f->ajuste_nota ? mb_substr($f->ajuste_nota, 0, 255) : null, 'redondeo_flete' => $f->redondeo_flete_monto,
                'total' => $f->total ?? 0, 'moneda' => $f->moneda ?: 'USD', 'fecha_comercial' => $f->fecha, 'vence_el' => $f->vencimiento_fecha, 'plazo_etiqueta' => $f->pago_plazo_etiqueta ? mb_substr($f->pago_plazo_etiqueta, 0, 30) : null,
                'emitida_en' => $this->hora($f->creado_en), 'enviada_en' => $this->hora($f->enviado_en), 'cobrada_en' => $this->hora($f->pagado_en), 'manual' => (bool) $f->manual, 'nota' => $f->nota,
                'estado_id' => $this->ctx->estado('aereo_liquidacion', $estado), 'origen_id' => $f->id_origen] + $this->ctx->sello();
        }
        $this->ctx->insertar('aereo_liquidaciones', $filas);
        $this->enlazarCargos();
    }

    /** Enlaza cada cargo de una liquidacion vigente (no anulada) con ella, segun los ids de cargo que traia la factura. */
    private function enlazarCargos(): void
    {
        $liqs = DB::table('aereo_liquidaciones as l')->join('estados as e', 'e.id', '=', 'l.estado_id')->where('e.codigo', '!=', 'anulada')->whereNotNull('l.origen_id')->pluck('l.id', 'l.origen_id')->all();
        $n = 0;
        foreach (DB::table('fact_facturas')->whereIn('id_origen', array_keys($liqs))->get(['id_origen', 'cargo_ids']) as $f) {
            $ids = json_decode((string) $f->cargo_ids, true) ?: [];
            $n += $ids ? DB::table('aereo_cargos')->whereIn('origen_id', $ids)->whereNull('liquidacion_id')->update(['liquidacion_id' => $liqs[$f->id_origen]]) : 0;
        }
        $this->ctx->contar('aereo_liquidaciones', 'cargos_enlazados', $n);
    }

    /** Una anulada cuyo cliente+vuelo tiene una liquidacion vigente posterior queda reemplazada por la primera de ellas. */
    private function reemplazos(): void
    {
        $anuladas = DB::table('aereo_liquidaciones as l')->join('estados as e', 'e.id', '=', 'l.estado_id')->where('e.codigo', 'anulada')->whereNotNull('l.vuelo_id')->get(['l.id', 'l.cliente_id', 'l.vuelo_id']);
        $n = 0;
        foreach ($anuladas as $a) {
            $nueva = DB::table('aereo_liquidaciones as l')->join('estados as e', 'e.id', '=', 'l.estado_id')->where('e.codigo', '!=', 'anulada')->where('l.cliente_id', $a->cliente_id)->where('l.vuelo_id', $a->vuelo_id)
                ->where('l.id', '>', $a->id)->whereNull('l.reemplaza_a_id')->orderBy('l.id')->value('l.id');
            $nueva && DB::table('aereo_liquidaciones')->where('id', $nueva)->update(['reemplaza_a_id' => $a->id]) && $n++;
        }
        $this->ctx->contar('aereo_liquidaciones', 'reemplazos_enlazados', $n);
    }

    /** Notas de credito: se enlazan por el numero de la liquidacion que corrigen. */
    private function notasCredito(): void
    {
        $hechas = $this->ctx->mapaDe('aereo_notas_credito');
        $liqs = DB::table('aereo_liquidaciones')->whereNotNull('numero')->pluck('id', 'numero')->all();
        $filas = [];
        foreach (DB::table('fact_credito_notas')->orderBy('id')->get() as $n) {
            if (isset($hechas[$n->id_origen])) {
                continue;
            }
            if (! isset($liqs[$n->factura_numero])) {
                $this->ctx->pendiente('aereo_nota_credito', $n->id_origen, 'liquidacion_no_encontrada', "Nota {$n->nc_numero} sobre {$n->factura_numero}.");
                continue;
            }
            $filas[] = ['numero' => $n->nc_numero, 'liquidacion_id' => $liqs[$n->factura_numero], 'fecha' => $n->issue_fecha, 'monto' => $n->monto, 'motivo' => mb_substr((string) $n->motivo, 0, 500), 'tipo' => $n->tipo ? mb_substr($n->tipo, 0, 30) : null,
                'aplicada_a' => $n->aplicada_a ? mb_substr($n->aplicada_a, 0, 30) : null, 'estado_id' => $this->ctx->estado('aereo_nota_credito', $n->anulado_en ? 'anulada' : 'emitida'), 'origen_id' => $n->id_origen] + $this->ctx->sello();
        }
        $this->ctx->insertar('aereo_notas_credito', $filas);
    }
}
