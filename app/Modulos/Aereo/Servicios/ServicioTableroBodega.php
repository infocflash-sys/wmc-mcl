<?php

namespace App\Modulos\Aereo\Servicios;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * TABLERO DE BODEGA AEREO: el estado de cada guia en un solo lugar (solo lectura).
 *
 * Replica el QUE del tablero de MCL (`inv_af_guias`), no el como: alli es una tabla derivada que
 * mantienen disparadores; aqui se calcula al consultar desde las tablas reales, asi nunca queda
 * desfasada. Estados, de menor a mayor avance (regla de MCL, Diego 29/10):
 *   booking     la guia esta en un booking, sin recepcion
 *   documental  hay recepcion pero la fisica no esta completa
 *   recibida    recepcion completa (o forzada)
 *   built       la guia esta cargada en algun ULD
 *   despachada  tiene orden de entrega (por ULD o por la guia misma)
 *   entregada   TODOS sus ULD (o la guia sin ULD) en ordenes cuyo chofer cerro la descarga
 * Una guia "en bodega" es la que todavia no esta despachada ni entregada.
 * Reglas propias (no probadas en MCL): una orden en borrador no cuenta como despacho; no existe
 * el estado manual que MCL permite fijar a mano.
 */
class ServicioTableroBodega
{
    /** Estados en orden de avance. */
    public const ESTADOS = ['booking', 'documental', 'recibida', 'built', 'despachada', 'entregada'];

    /** Tope de filas devueltas, para que la pantalla siga liviana. */
    public const LIMITE = 500;

    /** Filas del tablero con filtros {estado, cliente_id, buscar, en_bodega} y conteo por estado del total filtrado. */
    public function consultar(array $filtros = []): array
    {
        $filas = $this->calcular($this->guiasBase($filtros));
        $porEstado = array_fill_keys(self::ESTADOS, 0);
        foreach ($filas as $f) {
            $porEstado[$f->estado]++;
        }
        $visibles = $filas->filter(function ($f) use ($filtros) {
            if (($filtros['estado'] ?? '') !== '' && $f->estado !== $filtros['estado']) {
                return false;
            }

            return empty($filtros['en_bodega']) || $f->en_bodega;
        });

        return ['filas' => $visibles->take(self::LIMITE)->values(), 'total' => $visibles->count(), 'por_estado' => $porEstado];
    }

    /** Guias vigentes (no canceladas, de booking y vuelo vigentes) con su cliente y vuelo. */
    private function guiasBase(array $filtros): Collection
    {
        $q = DB::table('aereo_guias as g')
            ->join('aereo_bookings as b', 'b.id', '=', 'g.booking_id')
            ->join('aereo_vuelos as v', 'v.id', '=', 'b.vuelo_id')
            ->join('clientes as c', 'c.id', '=', 'b.cliente_id')
            ->join('estados as eg', 'eg.id', '=', 'g.estado_id')
            ->join('estados as eb', 'eb.id', '=', 'b.estado_id')
            ->join('estados as ev', 'ev.id', '=', 'v.estado_id')
            ->where('eg.codigo', '!=', 'cancelada')->where('eb.codigo', '!=', 'cancelado')->where('ev.codigo', '!=', 'cancelado')
            ->select('g.id', 'g.awb_normalizado', 'g.piezas_declaradas', 'g.peso_bruto_kg', 'g.created_at as guia_en', 'b.created_at as booking_en',
                'c.id as cliente_id', 'c.nombre as cliente', 'v.numero_vuelo', 'v.salida_programada');
        if (! empty($filtros['cliente_id'])) {
            $q->where('c.id', (int) $filtros['cliente_id']);
        }
        if (($filtros['buscar'] ?? '') !== '') {
            $q->where('g.awb_normalizado', 'like', '%' . preg_replace('/\D/', '', $filtros['buscar']) . '%');
        }

        return $q->orderByDesc('v.salida_programada')->orderBy('g.id')->get();
    }

    /** Agrega a cada guia su estado y fechas a partir de recepcion, ULD y ordenes de entrega (consultas por lote, sin N+1). */
    private function calcular(Collection $guias): Collection
    {
        $ids = $guias->pluck('id')->all();
        $recepciones = $this->recepciones($ids);
        $ulds = $this->ulds($ids);
        $porGuia = $this->ordenesPorGuia($ids);
        $cierres = $this->cierresPorOrden();

        return $guias->map(function ($g) use ($recepciones, $ulds, $porGuia, $cierres) {
            $g->estado = 'booking';
            $g->fecha_estado = $g->booking_en;
            if ($r = $recepciones[$g->id] ?? null) {
                $g->estado = in_array($r->codigo, ['completa', 'forzada'], true) ? 'recibida' : 'documental';
                $g->fecha_estado = $r->created_at;
            }
            $misUlds = $ulds[$g->id] ?? collect();
            if ($misUlds->isNotEmpty()) {
                $g->estado = 'built';
                $g->fecha_estado = $misUlds->min('created_at');
            }
            [$despachada, $entregada] = $this->despacho($g, $misUlds, $porGuia[$g->id] ?? collect(), $cierres);
            if ($despachada) {
                $g->estado = 'despachada';
                $g->fecha_estado = $despachada;
            }
            if ($entregada) {
                $g->estado = 'entregada';
                $g->fecha_estado = $entregada;
            }
            $g->ulds = $misUlds->count();
            $g->en_bodega = ! in_array($g->estado, ['despachada', 'entregada'], true);

            return $g;
        });
    }

    /**
     * Fecha de despacho y de entrega de una guia. Con ULD: despachada si alguno esta en una orden;
     * entregada solo si TODOS estan en ordenes cerradas. Sin ULD: la orden que nombra a la guia.
     */
    private function despacho(object $g, Collection $misUlds, Collection $ordenesGuia, Collection $cierres): array
    {
        if ($misUlds->isNotEmpty()) {
            $porUld = $misUlds->map(fn ($u) => collect($u->ordenes));
            $conOrden = $porUld->filter(fn ($o) => $o->isNotEmpty());
            if ($conOrden->isEmpty()) {
                return [null, null];
            }
            $despachada = $conOrden->flatten()->min('fecha');
            $cerradas = $porUld->map(fn ($o) => $o->map(fn ($x) => $cierres[$x->id] ?? null)->filter()->max());
            $entregada = $cerradas->every(fn ($c) => $c) ? $cerradas->max() : null;

            return [$despachada, $entregada];
        }
        if ($ordenesGuia->isEmpty()) {
            return [null, null];
        }

        return [$ordenesGuia->min('fecha'), $ordenesGuia->map(fn ($o) => $cierres[$o->id] ?? null)->filter()->max()];
    }

    /** Recepcion vigente de cada guia (la mas reciente que no este cancelada). */
    private function recepciones(array $ids): array
    {
        return DB::table('aereo_recepciones as r')->join('estados as e', 'e.id', '=', 'r.estado_id')
            ->whereIn('r.guia_id', $ids)->where('e.codigo', '!=', 'cancelada')
            ->orderBy('r.id')->get(['r.guia_id', 'r.created_at', 'e.codigo'])->keyBy('guia_id')->all();
    }

    /** ULD donde esta cargada cada guia (carga activa), con las ordenes de entrega que llevan ese ULD. */
    private function ulds(array $ids): array
    {
        $cargas = DB::table('aereo_uld_guias as ug')->join('aereo_ulds as u', 'u.id', '=', 'ug.uld_id')
            ->join('estados as eu', 'eu.id', '=', 'ug.estado_id')->where('eu.codigo', 'activa')->whereIn('ug.guia_id', $ids)
            ->get(['ug.guia_id', 'ug.uld_id', 'u.created_at']);
        $ordenes = DB::table('aereo_orden_entrega_ulds as ou')->join('aereo_ordenes_entrega as o', 'o.id', '=', 'ou.orden_entrega_id')
            ->join('estados as eo', 'eo.id', '=', 'o.estado_id')->join('estados as eu', 'eu.id', '=', 'ou.estado_id')
            ->where('eu.codigo', 'activa')->where('eo.codigo', 'despachada')->whereNotNull('ou.uld_id')
            ->whereIn('ou.uld_id', $cargas->pluck('uld_id')->unique()->all())
            ->get(['ou.uld_id', 'o.id', 'o.fecha'])->groupBy('uld_id');

        return $cargas->map(function ($c) use ($ordenes) {
            $c->ordenes = ($ordenes[$c->uld_id] ?? collect())->all();

            return $c;
        })->groupBy('guia_id')->all();
    }

    /** Ordenes despachadas que nombran a la guia directamente (carga suelta o DO por master). */
    private function ordenesPorGuia(array $ids): array
    {
        return DB::table('aereo_orden_entrega_guias as og')->join('aereo_ordenes_entrega as o', 'o.id', '=', 'og.orden_entrega_id')
            ->join('estados as eo', 'eo.id', '=', 'o.estado_id')->join('estados as eg', 'eg.id', '=', 'og.estado_id')
            ->where('eg.codigo', 'activa')->where('eo.codigo', 'despachada')->whereIn('og.guia_id', $ids)
            ->get(['og.guia_id', 'o.id', 'o.fecha'])->groupBy('guia_id')->all();
    }

    /** Fecha en que el chofer cerro la descarga de cada orden (hito "fin de descarga"). */
    private function cierresPorOrden(): Collection
    {
        return DB::table('aereo_entregas_seguimiento')->whereNotNull('descarga_fin_en')->pluck('descarga_fin_en', 'orden_entrega_id');
    }
}
