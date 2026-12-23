<?php

namespace App\Modulos\Ventas\Servicios;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * VENTAS (solo lectura): vista general para gerencia de lo facturado por la compania.
 *
 * Junta las cuatro fuentes de facturacion que tiene la plataforma, cada una con su tabla, su fecha comercial y sus estados:
 *   - Carga aerea (aereo_liquidaciones)        fecha comercial = fecha_comercial
 *   - Avianca / Tampa (avi_liquidaciones)      fecha = emitida_el
 *   - Almacen y contenedores (alm_liquidaciones)
 *   - Servicios de bodega (alm_servicio_liquidaciones)
 *
 * Reglas (propias de esta pantalla, no replican una pantalla de MCL, que no tiene un panel asi):
 *   - VENTA = liquidacion emitida (o cobrada / pagada). Los borradores no son venta: se muestran aparte como "por emitir".
 *   - Las anuladas no suman: se muestran aparte para que el total cierre contra el libro.
 *   - Solo se suma USD (es la moneda de toda la facturacion); si apareciera otra moneda se informa la cantidad y no se mezcla.
 *   - COBRADO solo existe donde la referencia lo registra (servicios de bodega "pagada" y liquidaciones aereas "cobrada"):
 *     la carga aerea de MCL no registra cobranza, asi que no se lo presenta como cobranza total.
 */
class ServicioVentas
{
    /** Cada fuente: etiqueta, tabla, columna de fecha, y como se clasifican sus estados. */
    public const FUENTES = [
        'aereo' => ['etiqueta' => 'Carga aérea', 'tabla' => 'aereo_liquidaciones', 'fecha' => 'fecha_comercial', 'venta' => ['emitida', 'cobrada'], 'cobrado' => ['cobrada'], 'borrador' => ['borrador']],
        'avianca' => ['etiqueta' => 'Avianca / Tampa', 'tabla' => 'avi_liquidaciones', 'fecha' => 'emitida_el', 'venta' => ['emitida'], 'cobrado' => [], 'borrador' => ['borrador', 'revisada']],
        'almacen' => ['etiqueta' => 'Almacén y contenedores', 'tabla' => 'alm_liquidaciones', 'fecha' => 'emitida_el', 'venta' => ['emitida'], 'cobrado' => [], 'borrador' => ['borrador']],
        'bodega' => ['etiqueta' => 'Servicios de bodega', 'tabla' => 'alm_servicio_liquidaciones', 'fecha' => 'emitida_el', 'venta' => ['emitida', 'pagada'], 'cobrado' => ['pagada'], 'borrador' => ['borrador']],
    ];

    /** Anios con ventas registradas (el mas reciente primero), para el selector. */
    public function anios(): Collection
    {
        $anios = collect();
        foreach (self::FUENTES as $f) {
            DB::table($f['tabla'])->whereNotNull($f['fecha'])->selectRaw("distinct year({$f['fecha']}) as a")->pluck('a')->each(fn ($a) => $anios->push((int) $a));
        }

        return $anios->unique()->sortDesc()->values();
    }

    /**
     * Resumen completo de un anio (o de todos si $anio es null), opcionalmente de una sola linea de negocio.
     * Devuelve los indicadores de cabecera, la serie mensual por linea, el ranking de clientes y el cuadro por linea.
     */
    public function resumen(?int $anio, ?string $linea = null): array
    {
        $filas = $this->filas($anio, $linea);
        $venta = $filas->where('clase', 'venta');
        $meses = $this->serieMensual($venta, $anio);
        $total = (float) $venta->sum('total');

        return [
            'total' => $total, 'cantidad' => (int) $venta->sum('n'),
            'cobrado' => (float) $filas->where('clase', 'cobrado')->sum('total'),
            'anuladas' => ['n' => (int) $filas->where('clase', 'anulada')->sum('n'), 'total' => (float) $filas->where('clase', 'anulada')->sum('total')],
            'por_emitir' => $this->porEmitir($linea),
            'otras_monedas' => (int) $filas->where('clase', 'otra_moneda')->sum('n'),
            'meses' => $meses, 'comparacion' => $this->comparacion($meses),
            'promedio_mensual' => $meses->count() ? $total / max(1, $meses->filter(fn ($m) => $m['total'] > 0)->count()) : 0.0,
            'lineas' => $this->porLinea($venta, $total), 'clientes' => $this->ranking($venta, $total),
        ];
    }

    /**
     * Trae las liquidaciones agrupadas por fuente, cliente, mes y clase (venta, cobrado, anulada).
     * "cobrado" repite las filas de venta que ya figuran cobradas/pagadas, para sacar el cobrado sin duplicar la venta.
     */
    private function filas(?int $anio, ?string $linea): Collection
    {
        $salida = collect();
        foreach (self::FUENTES as $clave => $f) {
            if ($linea && $linea !== $clave) {
                continue;
            }
            $fecha = "coalesce(l.{$f['fecha']}, date(l.created_at))"; // sin fecha comercial se usa la de alta, asi nada queda fuera del total
            $q = DB::table($f['tabla'] . ' as l')->join('estados as e', 'e.id', '=', 'l.estado_id')
                ->selectRaw("l.cliente_id, date_format({$fecha}, '%Y-%m') as mes, e.codigo as estado, l.moneda, count(*) as n, sum(l.total) as total")->groupBy('l.cliente_id', 'mes', 'e.codigo', 'l.moneda');
            $anio && $q->whereRaw("year({$fecha}) = ?", [$anio]);
            foreach ($q->get() as $r) {
                if ($r->moneda !== 'USD') {
                    $salida->push(['fuente' => $clave, 'cliente_id' => $r->cliente_id, 'mes' => $r->mes, 'clase' => 'otra_moneda', 'n' => (int) $r->n, 'total' => 0.0]);
                    continue;
                }
                $base = ['fuente' => $clave, 'cliente_id' => $r->cliente_id, 'mes' => $r->mes, 'n' => (int) $r->n, 'total' => (float) $r->total];
                in_array($r->estado, $f['venta'], true) && $salida->push($base + ['clase' => 'venta']);
                in_array($r->estado, $f['cobrado'], true) && $salida->push($base + ['clase' => 'cobrado']);
                $r->estado === 'anulada' && $salida->push($base + ['clase' => 'anulada']);
            }
        }

        return $salida;
    }

    /**
     * Lo que esta en borrador (o revisado) y todavia no es venta. Es la cartera por emitir de HOY: no depende del anio elegido
     * porque un borrador puede no tener fecha comercial. Devuelve cantidad, total y el aporte de cada linea.
     */
    private function porEmitir(?string $linea): array
    {
        $lineas = [];
        foreach (self::FUENTES as $clave => $f) {
            if (($linea && $linea !== $clave) || ! $f['borrador']) {
                continue;
            }
            $cartera = DB::table($f['tabla'] . ' as l')->join('estados as e', 'e.id', '=', 'l.estado_id')->whereIn('e.codigo', $f['borrador'])->where('l.moneda', 'USD')->selectRaw('count(*) as n, coalesce(sum(l.total), 0) as total')->first();
            $cartera->n && $lineas[$clave] = ['etiqueta' => $f['etiqueta'], 'n' => (int) $cartera->n, 'total' => (float) $cartera->total];
        }

        return ['n' => array_sum(array_column($lineas, 'n')), 'total' => array_sum(array_column($lineas, 'total')), 'lineas' => $lineas];
    }

    /** Serie mensual: para cada mes, el total y lo aportado por cada linea de negocio (incluye meses sin ventas dentro del rango). */
    private function serieMensual(Collection $venta, ?int $anio): Collection
    {
        if ($venta->isEmpty()) {
            return collect();
        }
        $desde = Carbon::createFromFormat('Y-m', $venta->min('mes'))->startOfMonth();
        $hasta = Carbon::createFromFormat('Y-m', $venta->max('mes'))->startOfMonth();
        $serie = collect();
        for ($m = $desde->copy(); $m <= $hasta; $m->addMonth()) {
            $clave = $m->format('Y-m');
            $delMes = $venta->where('mes', $clave);
            $serie->push(['mes' => $clave, 'total' => (float) $delMes->sum('total'), 'n' => (int) $delMes->sum('n'),
                'por_linea' => collect(self::FUENTES)->map(fn ($f, $k) => (float) $delMes->where('fuente', $k)->sum('total'))->all()]);
        }

        return $serie;
    }

    /**
     * Ultimo mes completo contra el anterior. El mes en curso se descarta porque todavia esta incompleto y
     * mostraria una caida falsa. Devuelve null si no hay dos meses completos para comparar.
     */
    private function comparacion(Collection $meses): ?array
    {
        $completos = $meses->filter(fn ($m) => $m['mes'] < now()->format('Y-m'))->values();
        if ($completos->count() < 2) {
            return null;
        }
        [$ant, $ult] = [$completos[$completos->count() - 2], $completos->last()];

        return ['mes' => $ult['mes'], 'total' => $ult['total'], 'anterior_mes' => $ant['mes'], 'anterior' => $ant['total'],
            'variacion' => $ant['total'] > 0 ? ($ult['total'] - $ant['total']) / $ant['total'] * 100 : null];
    }

    /** Cuadro por linea de negocio con su participacion sobre el total vendido. */
    private function porLinea(Collection $venta, float $total): Collection
    {
        return collect(self::FUENTES)->map(function ($f, $k) use ($venta, $total) {
            $v = (float) $venta->where('fuente', $k)->sum('total');

            return ['clave' => $k, 'etiqueta' => $f['etiqueta'], 'total' => $v, 'n' => (int) $venta->where('fuente', $k)->sum('n'), 'pct' => $total > 0 ? $v / $total * 100 : 0.0];
        })->values();
    }

    /** Ranking de clientes por venta (los 10 primeros y el resto agrupado), con participacion acumulada para ver la concentracion. */
    private function ranking(Collection $venta, float $total): array
    {
        $nombres = DB::table('clientes')->whereIn('id', $venta->pluck('cliente_id')->unique())->pluck('nombre', 'id');
        $todos = $venta->groupBy('cliente_id')->map(fn ($g, $id) => ['cliente' => $nombres[$id] ?? ('Cliente ' . $id), 'total' => (float) $g->sum('total'), 'n' => (int) $g->sum('n'),
            'lineas' => $g->pluck('fuente')->unique()->values()->all()])->sortByDesc('total')->values();
        $acum = 0.0;
        $top = $todos->take(10)->map(function ($c) use (&$acum, $total) {
            $acum += $c['total'];

            return $c + ['pct' => $total > 0 ? $c['total'] / $total * 100 : 0.0, 'acum' => $total > 0 ? $acum / $total * 100 : 0.0];
        });
        $resto = $todos->slice(10);

        return ['top' => $top, 'activos' => $todos->count(), 'resto_n' => $resto->count(), 'resto_total' => (float) $resto->sum('total'),
            'top3_pct' => $total > 0 ? (float) $todos->take(3)->sum('total') / $total * 100 : 0.0];
    }
}
