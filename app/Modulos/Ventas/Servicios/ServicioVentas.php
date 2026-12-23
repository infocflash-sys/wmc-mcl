<?php

namespace App\Modulos\Ventas\Servicios;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * VENTAS (solo lectura): vista general para gerencia de lo facturado por la compania, sobre las cuatro fuentes de facturacion
 * que arma ConsultaVentas (carga aerea, Avianca / Tampa, almacen y servicios de bodega).
 *
 * Reglas (propias de esta pantalla; la plataforma de referencia no tiene un panel asi):
 *   - VENTA = liquidacion emitida (o cobrada / pagada), ubicada por su fecha comercial. Los borradores no son venta: van aparte como "por emitir".
 *   - Las anuladas no suman: se muestran aparte para que el total cierre contra el libro.
 *   - Solo se suma USD; si apareciera otra moneda se informa la cantidad y no se mezcla.
 *   - COBRADO = lo cobrado de las ventas del rango (cobros en carga aerea, "pagada" en bodega). PENDIENTE DE COBRAR = vendido - cobrado.
 *     Avianca / Tampa y almacen no registran cobranza, y a la carga aerea todavia no se le cargo ningun cobro: en esas lineas el
 *     pendiente es TODO lo vendido y no significa deuda confirmada (la pantalla lo avisa linea por linea).
 */
class ServicioVentas
{
    /** Las fuentes y su configuracion (el detalle vive en ConsultaVentas). */
    public const FUENTES = ConsultaVentas::FUENTES;

    /** Con un rango de hasta este numero de dias las barras son diarias; con mas, mensuales. */
    private const MAX_DIAS_DIARIO = 45;

    public function __construct(private ConsultaVentas $consulta)
    {
    }

    /** Anios con ventas registradas (el mas reciente primero), para armar el rango por defecto. */
    public function anios(): Collection
    {
        return $this->consulta->anios();
    }

    /** Completa el filtro con los valores por defecto (sin limite de fecha, sin linea ni cliente) para que cualquier llamada sea valida. */
    private function normalizar(array $filtro): array
    {
        return $filtro + ['desde' => null, 'hasta' => null, 'linea' => null, 'cliente' => null];
    }

    /**
     * Resumen completo del rango y filtros pedidos: indicadores de cabecera, cobranza, serie por periodo, cuadro por linea y ranking de clientes.
     *
     * @param array{desde:?string,hasta:?string,linea:?string,cliente:?string} $filtro
     */
    public function resumen(array $filtro): array
    {
        $filtro = $this->normalizar($filtro);
        $gran = $this->granularidad($filtro);
        $filas = $this->consulta->filas($filtro, $gran);
        $venta = $filas->where('clase', 'venta');
        $total = (float) $venta->sum('total');
        $cobrado = (float) $venta->sum('cobrado');
        $serie = $this->serie($venta, $gran);
        $conVentas = $serie->filter(fn ($m) => $m['total'] > 0)->count();

        return [
            'total' => $total, 'cantidad' => (int) $venta->sum('n'), 'cobrado' => $cobrado, 'pendiente' => $total - $cobrado, 'pct_cobrado' => $total > 0 ? $cobrado / $total * 100 : 0.0,
            'anuladas' => ['n' => (int) $filas->where('clase', 'anulada')->sum('n'), 'total' => (float) $filas->where('clase', 'anulada')->sum('total')],
            'por_emitir' => $this->consulta->porEmitir($filtro['linea'], $filtro['cliente']), 'otras_monedas' => (int) $filas->where('clase', 'otra_moneda')->sum('n'),
            'granularidad' => $gran, 'serie' => $serie, 'comparacion' => $this->comparacion($filtro, $total, $serie, $gran),
            'promedio' => $conVentas ? $total / $conVentas : 0.0, 'lineas' => $this->porLinea($venta, $total), 'clientes' => $this->ranking($venta, $total, 10),
        ];
    }

    /**
     * Desglose de UNA linea de negocio: todos sus clientes (sin recortar a 10) con lo vendido, su participacion dentro de la linea,
     * lo cobrado y lo pendiente, y la serie por periodo de la linea. Respeta el rango de fechas y la busqueda por cliente.
     */
    public function detalleLinea(array $filtro, string $linea): array
    {
        $filtro = $this->normalizar($filtro);
        $filtro['linea'] = $linea;
        $gran = $this->granularidad($filtro);
        $venta = $this->consulta->filas($filtro, $gran)->where('clase', 'venta');
        $total = (float) $venta->sum('total');
        $cobrado = (float) $venta->sum('cobrado');

        return ['linea' => self::FUENTES[$linea], 'clave' => $linea, 'total' => $total, 'cobrado' => $cobrado, 'pendiente' => $total - $cobrado, 'cantidad' => (int) $venta->sum('n'),
            'granularidad' => $gran, 'serie' => $this->serie($venta, $gran), 'clientes' => $this->ranking($venta, $total, null)];
    }

    /** Barras diarias si el rango es corto (hasta 45 dias) y mensuales en cualquier otro caso. */
    public function granularidad(array $filtro): string
    {
        if ($filtro['desde'] && $filtro['hasta'] && Carbon::parse($filtro['desde'])->diffInDays(Carbon::parse($filtro['hasta'])) <= self::MAX_DIAS_DIARIO) {
            return 'dia';
        }

        return 'mes';
    }

    /** Serie por periodo (dia o mes): total, cantidad y aporte de cada linea; incluye los periodos sin ventas entre el primero y el ultimo. */
    private function serie(Collection $venta, string $gran): Collection
    {
        if ($venta->isEmpty()) {
            return collect();
        }
        $dia = $gran === 'dia';
        $desde = Carbon::parse($venta->min('periodo') . ($dia ? '' : '-01'))->startOfDay();
        $hasta = Carbon::parse($venta->max('periodo') . ($dia ? '' : '-01'))->startOfDay();
        $serie = collect();
        for ($p = $desde->copy(); $p <= $hasta; $dia ? $p->addDay() : $p->addMonth()) {
            $delPeriodo = $venta->where('periodo', $p->format($dia ? 'Y-m-d' : 'Y-m'));
            $serie->push(['periodo' => $p->format($dia ? 'Y-m-d' : 'Y-m'), 'total' => (float) $delPeriodo->sum('total'), 'n' => (int) $delPeriodo->sum('n'),
                'por_linea' => collect(self::FUENTES)->map(fn ($f, $k) => (float) $delPeriodo->where('fuente', $k)->sum('total'))->all()]);
        }

        return $serie;
    }

    /**
     * Compara con el periodo anterior de igual duracion si el rango esta acotado y ese periodo tuvo ventas. Si no, cae al ultimo mes
     * completo contra el anterior (el mes en curso se descarta porque esta incompleto y mostraria una caida falsa). Null si no hay con que comparar.
     */
    private function comparacion(array $filtro, float $total, Collection $serie, string $gran): ?array
    {
        if ($filtro['desde'] && $filtro['hasta']) {
            $dias = Carbon::parse($filtro['desde'])->diffInDays(Carbon::parse($filtro['hasta'])) + 1;
            $finAnt = Carbon::parse($filtro['desde'])->subDay();
            $iniAnt = $finAnt->copy()->subDays($dias - 1);
            $previo = (float) $this->consulta->filas(['desde' => $iniAnt->toDateString(), 'hasta' => $finAnt->toDateString()] + $filtro, 'mes')->where('clase', 'venta')->sum('total');
            if ($previo > 0) {
                return $this->variacion('Contra el período anterior de igual duración (' . $iniAnt->format('d/m/Y') . ' al ' . $finAnt->format('d/m/Y') . ')', $total, $previo);
            }
        }
        $completos = $gran === 'mes' ? $serie->filter(fn ($m) => $m['periodo'] < now()->format('Y-m'))->values() : collect();
        if ($completos->count() < 2) {
            return null;
        }
        [$ant, $ult] = [$completos[$completos->count() - 2], $completos->last()];
        $mes = fn (string $m) => Carbon::createFromFormat('Y-m-d', $m . '-01')->locale('es')->isoFormat('MMMM YYYY');

        return $this->variacion(ucfirst($mes($ult['periodo'])) . ' contra ' . $mes($ant['periodo']), $ult['total'], $ant['total']);
    }

    /** Arma el resultado de una comparacion (variacion en porcentaje, nula si el anterior fue cero). */
    private function variacion(string $titulo, float $actual, float $anterior): array
    {
        return ['titulo' => $titulo, 'actual' => $actual, 'anterior' => $anterior, 'variacion' => $anterior > 0 ? ($actual - $anterior) / $anterior * 100 : null];
    }

    /** Cuadro por linea de negocio: vendido, participacion, cobrado, pendiente y si la linea registra cobranza. */
    private function porLinea(Collection $venta, float $total): Collection
    {
        return collect(self::FUENTES)->map(function ($f, $k) use ($venta, $total) {
            $v = (float) $venta->where('fuente', $k)->sum('total');
            $c = (float) $venta->where('fuente', $k)->sum('cobrado');

            return ['clave' => $k, 'etiqueta' => $f['etiqueta'], 'total' => $v, 'n' => (int) $venta->where('fuente', $k)->sum('n'), 'pct' => $total > 0 ? $v / $total * 100 : 0.0,
                'cobrado' => $c, 'pendiente' => $v - $c, 'cobranza' => $f['cobranza'] === 'ninguna' ? 'no_registra' : ($c > 0 ? 'registrada' : 'sin_cobros'),
                'clientes' => $venta->where('fuente', $k)->pluck('cliente_id')->unique()->count()];
        })->values();
    }

    /**
     * Ranking de clientes por venta con participacion y acumulado (para ver la concentracion). Con $limite devuelve esos primeros y
     * agrupa el resto; con null devuelve todos (desglose de una linea).
     */
    private function ranking(Collection $venta, float $total, ?int $limite): array
    {
        $nombres = DB::table('clientes')->whereIn('id', $venta->pluck('cliente_id')->unique())->pluck('nombre', 'id');
        $todos = $venta->groupBy('cliente_id')->map(fn ($g, $id) => ['cliente_id' => $id, 'cliente' => $nombres[$id] ?? ('Cliente ' . $id), 'total' => (float) $g->sum('total'),
            'cobrado' => (float) $g->sum('cobrado'), 'n' => (int) $g->sum('n')])->sortByDesc('total')->values();
        $acum = 0.0;
        $lista = ($limite ? $todos->take($limite) : $todos)->map(function ($c) use (&$acum, $total) {
            $acum += $c['total'];

            return $c + ['pendiente' => $c['total'] - $c['cobrado'], 'pct' => $total > 0 ? $c['total'] / $total * 100 : 0.0, 'acum' => $total > 0 ? $acum / $total * 100 : 0.0];
        });
        $resto = $limite ? $todos->slice($limite) : collect();

        return ['top' => $lista, 'activos' => $todos->count(), 'resto_n' => $resto->count(), 'resto_total' => (float) $resto->sum('total'),
            'top3_pct' => $total > 0 ? (float) $todos->take(3)->sum('total') / $total * 100 : 0.0];
    }
}
