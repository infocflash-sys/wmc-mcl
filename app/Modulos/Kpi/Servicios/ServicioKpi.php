<?php

namespace App\Modulos\Kpi\Servicios;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * KPI Y COSTOS (solo lectura). Calcula los tableros que MCL arma con hechos precalculados:
 *  - tiempos por guia (permanencia en bodega = ingreso fisico -> salida de bodega; transporte = salida -> llegada a la aerolinea),
 *  - metas de kilos por ULD de cada cliente/aerolinea contra el promedio real cargado,
 *  - costos por dia y por etapa (documental, recepcion, produccion, screening, indirecto, otros) y su costo por kilo producido.
 * Fuente de los hechos historicos: el volcado `kpi_*` de la referencia (la plataforma nueva todavia no registra la hora de
 * "inicio de armado" de cada guia, por eso el historico no se puede rearmar solo con las tablas operativas). Los costos estan en centavos.
 */
class ServicioKpi
{
    /** Meses con datos de tiempos, el mas reciente primero (formato AAAA-MM). */
    public function mesesDeTiempos(): Collection
    {
        return DB::table('kpi_guias')->whereNotNull('ingreso_fisico')->selectRaw("date_format(ingreso_fisico, '%Y-%m') as mes")->groupBy('mes')->orderByDesc('mes')->pluck('mes');
    }

    /** Meses con costos cargados, el mas reciente primero. */
    public function mesesDeCostos(): Collection
    {
        return DB::table('kpi_costos_dia')->selectRaw("date_format(dia, '%Y-%m') as mes")->groupBy('mes')->orderByDesc('mes')->pluck('mes');
    }

    /** Tiempos por cliente en un mes: guias, kilos, promedios y percentil 90 de permanencia y transporte (en horas). */
    public function tiempos(string $mes): array
    {
        $filas = DB::table('kpi_guias')->whereRaw("date_format(ingreso_fisico, '%Y-%m') = ?", [$mes])->get(['cliente_nombre', 'kilos', 'dwell_hrs', 'transport_hrs', 'franja', 'salida_bodega']);
        $porCliente = $filas->groupBy('cliente_nombre')->map(fn (Collection $g, string $c) => [
            'cliente' => $c, 'guias' => $g->count(), 'kilos' => (float) $g->sum('kilos'), 'sin_salida' => $g->whereNull('salida_bodega')->count(),
            'dwell_prom' => $this->promedio($g->pluck('dwell_hrs')), 'dwell_p90' => $this->percentil($g->pluck('dwell_hrs'), 90),
            'transp_prom' => $this->promedio($g->pluck('transport_hrs')), 'transp_p90' => $this->percentil($g->pluck('transport_hrs'), 90),
        ])->sortByDesc('guias')->values();

        return ['clientes' => $porCliente, 'franjas' => $filas->whereNotNull('franja')->groupBy('franja')->map->count(),
            'total' => ['guias' => $filas->count(), 'kilos' => (float) $filas->sum('kilos'), 'dwell_prom' => $this->promedio($filas->pluck('dwell_hrs')), 'transp_prom' => $this->promedio($filas->pluck('transport_hrs'))]];
    }

    /** Metas de kilos por ULD y promedio real (kilos de un cliente cargados en cada ULD de ese tipo). Lectura inferida del nombre del campo. */
    public function metas(): Collection
    {
        $real = DB::table('aereo_uld_guias as ug')->join('aereo_ulds as u', 'u.id', '=', 'ug.uld_id')->join('aereo_uld_tipos as t', 't.id', '=', 'u.uld_tipo_id')
            ->join('aereo_guias as g', 'g.id', '=', 'ug.guia_id')->join('aereo_bookings as b', 'b.id', '=', 'g.booking_id')->where('ug.es_activa', true)
            ->groupBy('b.cliente_id', 'u.id', 't.codigo', 't.cubierta')->selectRaw("b.cliente_id, t.codigo, t.cubierta, coalesce(sum(ug.peso_kg), 0) as kg")->havingRaw("kg > 0")->get()
            ->groupBy('cliente_id')->map(fn (Collection $g) => $g->groupBy(fn ($r) => $r->codigo . '_' . $r->cubierta)->map(fn (Collection $x) => ['kg' => round($x->avg('kg')), 'ulds' => $x->count()]));

        $ids = DB::table('clientes')->pluck('id', 'nombre');   // el id de la meta es el de la referencia: se une por nombre

        return DB::table('kpi_metas')->orderBy('cliente_nombre')->get()->map(function ($m) use ($real, $ids) {
            $metas = [];
            foreach (['pag_md', 'pmc_ld', 'fqa_ld', 'pla_ld', 'dqf_ld', 'ake_ld', 'pag_ld', 'pmc_md', 'pqa_ld'] as $k) {
                $meta = $m->{'metas_' . $k};
                $r = ($real[$ids[$m->cliente_nombre] ?? 0] ?? collect())[strtoupper($k)] ?? null;
                $meta !== null && $metas[strtoupper($k)] = ['meta' => (float) $meta, 'real' => $r['kg'] ?? null, 'ulds' => $r['ulds'] ?? 0];
            }

            return ['cliente' => $m->cliente_nombre, 'aerolinea' => $m->aerolinea, 'metas' => $metas];
        });
    }

    /** Costos de un mes: total por etapa, kilos producidos y costo por kilo; mas el detalle diario. */
    public function costos(string $mes): array
    {
        $dias = DB::table('kpi_costos_dia')->whereRaw("date_format(dia, '%Y-%m') = ?", [$mes])->orderBy('dia')->get();
        $etapas = ['documental', 'recepcion', 'produccion', 'screening', 'indirecto', 'otros'];
        $total = [];
        foreach ($etapas as $e) {
            $total[$e] = $dias->sum('costo_' . $e) / 100;
        }
        $kgProd = $dias->sum('kg_prod_af') + $dias->sum('kg_prod_av');
        $gasto = array_sum($total);

        return ['dias' => $dias, 'etapas' => $total, 'gasto' => $gasto, 'kg_producidos' => (float) $kgProd, 'usd_por_kg' => $kgProd > 0 ? $gasto / $kgProd : null,
            'kg_doc' => (float) ($dias->sum('kg_doc_af') + $dias->sum('kg_doc_av')), 'kg_rec' => (float) ($dias->sum('kg_rec_af') + $dias->sum('kg_rec_av'))];
    }

    /** Meses con posiciones armadas (por fecha de vuelo), el mas reciente primero. */
    public function mesesDePosiciones(): Collection
    {
        return DB::table('uld_kpi_posiciones')->whereNotNull('fecha_vuelo')->selectRaw("date_format(fecha_vuelo, '%Y-%m') as mes")->groupBy('mes')->orderByDesc('mes')->pluck('mes');
    }

    /**
     * KPI de POSICIONES de un mes: una "posicion" es un ULD/pallet de un vuelo con sus AWB y kilos. Por cliente: posiciones, AWB, piezas,
     * kilos brutos y cobrables y kilos por posicion; por tipo de elemento (PMC, PAG...) y por destino.
     */
    public function posiciones(string $mes): array
    {
        $f = DB::table('uld_kpi_posiciones')->whereRaw("date_format(fecha_vuelo, '%Y-%m') = ?", [$mes])->get();
        $resumen = fn (Collection $g) => ['posiciones' => $g->count(), 'awbs' => (int) $g->sum('cant_awbs'), 'piezas' => (int) $g->sum('cant_piezas'), 'gross' => round($g->sum('kilos_gross')), 'chw' => round($g->sum('kilos_chw')),
            'kg_por_posicion' => $g->count() ? round($g->sum('kilos_chw') / $g->count()) : null];

        return ['total' => $resumen($f), 'clientes' => $f->groupBy('cliente_nombre')->map(fn ($g, $c) => ['nombre' => $c ?: '(sin cliente)'] + $resumen($g))->sortByDesc('chw')->values(),
            'tipos' => $f->groupBy('tipo_elemento')->map(fn ($g, $t) => ['nombre' => $t ?: '—'] + $resumen($g))->sortByDesc('posiciones')->values(),
            'destinos' => $f->groupBy('destino')->map(fn ($g, $d) => ['nombre' => $d ?: '—'] + $resumen($g))->sortByDesc('posiciones')->values()];
    }

    /** SKIDS entregados a los clientes por mes (IVI, Merflex...): skids y ULD por cliente y mes, mas el total de cada mes. */
    public function skids(): array
    {
        $f = DB::table('almacen_skid_mensual')->orderByDesc('mes')->get(['cliente_nombre', 'mes', 'skids', 'ulds']);

        return ['meses' => $f->groupBy('mes')->map(fn ($g, $m) => ['mes' => $m, 'skids' => (int) $g->sum('skids'), 'ulds' => (int) $g->sum('ulds'), 'clientes' => $g->values()])->values()];
    }

    /** Promedio de una coleccion de numeros (ignora vacios); null si no hay datos. */
    private function promedio(Collection $v): ?float
    {
        $v = $v->filter(fn ($x) => $x !== null);

        return $v->isEmpty() ? null : round($v->avg(), 1);
    }

    /** Percentil por el metodo del rango mas cercano (el mismo que se usa para los plazos); null si no hay datos. */
    private function percentil(Collection $v, int $p): ?float
    {
        $v = $v->filter(fn ($x) => $x !== null)->sort()->values();

        return $v->isEmpty() ? null : round((float) $v[max(0, (int) ceil($p / 100 * $v->count()) - 1)], 1);
    }
}
