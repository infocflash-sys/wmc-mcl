<?php

namespace App\Modulos\CuentaCorriente\Servicios;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/*
 * LIBRO DE CUENTA CORRIENTE de un cliente: bitacora cronologica de cada comprobante creado (factura/liquidacion, recibo/cobro y nota de credito)
 * con columnas Debe, Haber y Saldo que evoluciona fila a fila. No guarda nada propio: se arma leyendo los comprobantes de cada modulo, asi
 * nunca puede desviarse de ellos (una sola fuente de verdad, defecto #2 de la referencia).
 *
 * Reglas:
 *  - Debe = lo que el cliente debe (factura / liquidacion emitida); Haber = lo que paga o se le acredita (recibo, cobro, nota de credito).
 *  - Una liquidacion anulada se muestra en la bitacora (para que el rastro sea completo) pero NO mueve el saldo.
 *  - Saldo inicial: suma de todo lo anterior a la fecha "desde"; sin fecha, el saldo arranca en cero desde el inicio de los tiempos.
 *  - Orden: por fecha del comprobante y, a igual fecha, por creacion (facturas antes que sus cobros del mismo dia).
 */
class LibroCuentaCorriente
{
    /** Moneda de los comprobantes: hoy todo se liquida en dolares. */
    public const MONEDA = 'USD';

    /** Movimientos de un cliente (todos, ordenados), cada uno con tipo, numero, detalle, debe, haber y si afecta el saldo. */
    public function movimientos(int $clienteId): Collection
    {
        return $this->facturas($clienteId)->concat($this->cobros($clienteId))->concat($this->recibos($clienteId))->concat($this->notas($clienteId))
            ->sortBy(fn ($m) => sprintf('%s|%d|%08d', $m['fecha'], $m['orden'], $m['id']))->values();
    }

    /** Facturas: liquidaciones aereas, de almacen (contenedor), de servicios de bodega y de Avianca, ya emitidas (o anuladas, solo como rastro). */
    private function facturas(int $clienteId): Collection
    {
        $fuentes = [
            ['aereo_liquidaciones', 'aereo_liquidacion', 'Liquidación aérea', 'fecha_comercial', "coalesce(referencia, vuelo_numero, '')"],
            ['alm_liquidaciones', 'alm_liquidacion', 'Liquidación de almacén', 'emitida_el', "coalesce(referencia, contenedor_numero, booking_numero, '')"],
            ['alm_servicio_liquidaciones', 'alm_srv_liquidacion', 'Liquidación de servicios', 'emitida_el', "coalesce(referencia, awb_numero, po_numero, '')"],
            ['avi_liquidaciones', 'avi_liquidacion', 'Liquidación de Avianca', 'emitida_el', "coalesce(referencia, periodo_etiqueta, '')"],
        ];
        $filas = collect();
        foreach ($fuentes as [$tabla, $entidad, $etiqueta, $campoFecha, $detalle]) {
            $q = DB::table("{$tabla} as l")->join('estados as e', 'e.id', '=', 'l.estado_id')->where('l.cliente_id', $clienteId)->where('l.moneda', self::MONEDA)
                ->whereIn('e.codigo', ['emitida', 'revisada', 'pagada', 'cobrada', 'anulada'])->whereNotNull("l.{$campoFecha}")->whereNotNull('l.numero')
                ->selectRaw("l.id, l.numero, l.total, l.vence_el, e.codigo estado, l.{$campoFecha} fecha, {$detalle} detalle");
            foreach ($q->get() as $l) {
                $anulada = $l->estado === 'anulada';
                $filas->push(['id' => $l->id, 'fecha' => substr((string) $l->fecha, 0, 10), 'orden' => 1, 'tipo' => 'Factura', 'origen' => $etiqueta, 'numero' => $l->numero,
                    'detalle' => trim($etiqueta . ' ' . $l->detalle . ($anulada ? ' — ANULADA' : '')), 'debe' => $anulada ? 0.0 : round((float) $l->total, 2), 'haber' => 0.0, 'vence' => $l->vence_el, 'anulado' => $anulada]);
                // Los servicios de bodega se cobran marcando la liquidacion como pagada: el pago es un recibo del mismo importe en esa fecha.
                if ($entidad === 'alm_srv_liquidacion' && $l->estado === 'pagada') {
                    $pagada = DB::table($tabla)->where('id', $l->id)->value('pagada_el');
                    $filas->push(['id' => $l->id, 'fecha' => substr((string) ($pagada ?: $l->fecha), 0, 10), 'orden' => 2, 'tipo' => 'Recibo', 'origen' => 'Cobro de servicios', 'numero' => $l->numero,
                        'detalle' => 'Pago de la liquidación ' . $l->numero, 'debe' => 0.0, 'haber' => round((float) $l->total, 2), 'vence' => null, 'anulado' => false]);
                }
            }
        }

        return $filas;
    }

    /** Recibos: cobros vigentes de liquidaciones aereas (los anulados quedan como rastro sin mover el saldo). */
    private function cobros(int $clienteId): Collection
    {
        return DB::table('aereo_cobros as c')->join('aereo_liquidaciones as l', 'l.id', '=', 'c.liquidacion_id')->join('estados as e', 'e.id', '=', 'c.estado_id')->where('l.cliente_id', $clienteId)->whereNull('c.recibo_id')
            ->selectRaw('c.id, c.fecha, c.monto, c.medio, c.referencia, l.numero liquidacion, e.codigo estado')->get()->map(function ($c) {
                $anulado = $c->estado === 'anulado';

                return ['id' => $c->id, 'fecha' => substr((string) $c->fecha, 0, 10), 'orden' => 2, 'tipo' => 'Recibo', 'origen' => 'Cobro', 'numero' => 'COBRO-' . $c->id,
                    'detalle' => 'Cobro (' . $c->medio . ($c->referencia ? ' ' . $c->referencia : '') . ') de ' . $c->liquidacion . ($anulado ? ' — ANULADO' : ''), 'debe' => 0.0, 'haber' => $anulado ? 0.0 : round((float) $c->monto, 2), 'vence' => null, 'anulado' => $anulado];
            });
    }

    /** Recibos de cobranza vigentes: una fila por recibo con su total (imputado a facturas y a cuenta); los anulados quedan como rastro sin mover el saldo. */
    private function recibos(int $clienteId): Collection
    {
        return \App\Modulos\CuentaCorriente\Modelos\Recibo::withoutGlobalScopes()->where('cliente_id', $clienteId)->with(['estado', 'pagos', 'imputaciones.liquidacion'])->get()->map(function ($r) {
            $anulado = $r->estaEn('anulado');
            $medios = $r->pagos->map(fn ($p) => $p->medio . ($p->referencia ? ' ' . $p->referencia : ''))->implode(', ');
            $facturas = $r->imputaciones->map(fn ($i) => $i->liquidacion->numero)->implode(', ');
            $detalle = 'Recibo (' . $medios . ')' . ($facturas ? ' imputado a ' . $facturas : '') . ($r->aCuenta() > 0.00005 ? ' · a cuenta ' . number_format($r->aCuenta(), 2, ',', '.') : '') . ($anulado ? ' — ANULADO' : '');

            return ['id' => $r->id, 'recibo_id' => $r->id, 'fecha' => $r->fecha->toDateString(), 'orden' => 2, 'tipo' => 'Recibo', 'origen' => 'Recibo', 'numero' => $r->numero,
                'detalle' => $detalle, 'debe' => 0.0, 'haber' => $anulado ? 0.0 : round((float) $r->total, 2), 'vence' => null, 'anulado' => $anulado];
        });
    }

    /** Notas de credito de liquidaciones aereas: acreditan al cliente. */
    private function notas(int $clienteId): Collection
    {
        return DB::table('aereo_notas_credito as n')->join('aereo_liquidaciones as l', 'l.id', '=', 'n.liquidacion_id')->join('estados as e', 'e.id', '=', 'n.estado_id')->where('l.cliente_id', $clienteId)
            ->selectRaw('n.id, n.numero, n.fecha, n.monto, n.motivo, l.numero liquidacion, e.codigo estado')->get()->map(function ($n) {
                $anulada = $n->estado === 'anulada';

                return ['id' => $n->id, 'fecha' => substr((string) $n->fecha, 0, 10), 'orden' => 3, 'tipo' => 'Nota de crédito', 'origen' => 'Nota de crédito', 'numero' => $n->numero,
                    'detalle' => 'Sobre ' . $n->liquidacion . ': ' . $n->motivo . ($anulada ? ' — ANULADA' : ''), 'debe' => 0.0, 'haber' => $anulada ? 0.0 : round((float) $n->monto, 2), 'vence' => null, 'anulado' => $anulada];
            });
    }

    /**
     * Libro del cliente en un periodo: saldo inicial (todo lo anterior a `$desde`, o cero si no hay fecha), filas con saldo corrido y totales.
     *
     * @return array{saldo_inicial: float, filas: Collection, total_debe: float, total_haber: float, saldo_final: float}
     */
    public function libro(int $clienteId, ?string $desde = null, ?string $hasta = null): array
    {
        $todos = $this->movimientos($clienteId);
        $inicial = $desde ? round((float) $todos->filter(fn ($m) => $m['fecha'] < $desde)->sum(fn ($m) => $m['debe'] - $m['haber']), 2) : 0.0;
        $saldo = $inicial;
        $filas = $todos->filter(fn ($m) => (! $desde || $m['fecha'] >= $desde) && (! $hasta || $m['fecha'] <= $hasta))->values()
            ->map(function ($m) use (&$saldo) {
                $saldo = round($saldo + $m['debe'] - $m['haber'], 2);

                return $m + ['saldo' => $saldo];
            });

        return ['saldo_inicial' => $inicial, 'filas' => $filas, 'total_debe' => round((float) $filas->sum('debe'), 2), 'total_haber' => round((float) $filas->sum('haber'), 2), 'saldo_final' => $saldo];
    }

    /** Saldo de todos los clientes con movimientos: debe, haber, saldo, vencido (facturas sin cubrir con vencimiento pasado) y fecha del ultimo movimiento. */
    public function saldos(?string $hasta = null): Collection
    {
        $ids = collect(['aereo_liquidaciones', 'alm_liquidaciones', 'alm_servicio_liquidaciones', 'avi_liquidaciones'])->flatMap(fn ($t) => DB::table($t)->whereNotNull('numero')->distinct()->pluck('cliente_id'))->unique();
        $nombres = DB::table('clientes')->whereIn('id', $ids)->where('es_prueba', false)->pluck('nombre', 'id');
        $hoy = now()->toDateString();

        return $nombres->map(function ($nombre, $id) use ($hasta, $hoy) {
            $m = $this->movimientos((int) $id)->filter(fn ($x) => ! $hasta || $x['fecha'] <= $hasta);
            $saldo = round((float) $m->sum(fn ($x) => $x['debe'] - $x['haber']), 2);

            return ['cliente_id' => (int) $id, 'cliente' => $nombre, 'debe' => round((float) $m->sum('debe'), 2), 'haber' => round((float) $m->sum('haber'), 2), 'saldo' => $saldo,
                'vencido' => $saldo > 0 ? round(min($saldo, (float) $m->where('tipo', 'Factura')->where('anulado', false)->filter(fn ($x) => $x['vence'] && $x['vence'] < $hoy)->sum('debe')), 2) : 0.0,
                'ultimo' => $m->max('fecha')];
        })->sortByDesc('saldo')->values();
    }
}
