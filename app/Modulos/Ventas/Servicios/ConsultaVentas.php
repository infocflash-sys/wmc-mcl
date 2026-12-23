<?php

namespace App\Modulos\Ventas\Servicios;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * VENTAS: consulta de las liquidaciones de las cuatro fuentes de facturacion de la plataforma (solo lectura).
 *
 * Cada fuente tiene su tabla, su fecha comercial y su forma de registrar la cobranza:
 *   - aereo   (aereo_liquidaciones): cobranza por COBROS cargados contra la liquidacion (o estado "cobrada").
 *   - bodega  (alm_servicio_liquidaciones): cobranza por ESTADO "pagada".
 *   - avianca (avi_liquidaciones) y almacen (alm_liquidaciones): NO registran cobranza (ni la plataforma de referencia ni esta).
 */
class ConsultaVentas
{
    /** Cada fuente: etiqueta, tabla, columna de fecha, estados que cuentan como venta, estados en borrador y como registra la cobranza. */
    public const FUENTES = [
        'aereo' => ['etiqueta' => 'Carga aérea', 'tabla' => 'aereo_liquidaciones', 'fecha' => 'fecha_comercial', 'venta' => ['emitida', 'cobrada'], 'borrador' => ['borrador'], 'cobranza' => 'cobros'],
        'avianca' => ['etiqueta' => 'Avianca / Tampa', 'tabla' => 'avi_liquidaciones', 'fecha' => 'emitida_el', 'venta' => ['emitida'], 'borrador' => ['borrador', 'revisada'], 'cobranza' => 'ninguna'],
        'almacen' => ['etiqueta' => 'Almacén y contenedores', 'tabla' => 'alm_liquidaciones', 'fecha' => 'emitida_el', 'venta' => ['emitida'], 'borrador' => ['borrador'], 'cobranza' => 'ninguna'],
        'bodega' => ['etiqueta' => 'Servicios de bodega', 'tabla' => 'alm_servicio_liquidaciones', 'fecha' => 'emitida_el', 'venta' => ['emitida', 'pagada'], 'borrador' => ['borrador'], 'cobranza' => 'estado'],
    ];

    /** Fecha con la que se ubica una liquidacion: la comercial y, si no la tiene, la de alta (asi ninguna queda fuera del total). */
    private function fecha(array $f): string
    {
        return "coalesce(l.{$f['fecha']}, date(l.created_at))";
    }

    /** Anios con liquidaciones (el mas reciente primero), para armar el rango por defecto. */
    public function anios(): Collection
    {
        $anios = collect();
        foreach (self::FUENTES as $f) {
            DB::table($f['tabla'] . ' as l')->selectRaw('distinct year(' . $this->fecha($f) . ') as a')->pluck('a')->each(fn ($a) => $anios->push((int) $a));
        }

        return $anios->unique()->sortDesc()->values();
    }

    /**
     * Liquidaciones agrupadas por fuente, cliente, periodo (mes o dia) y clase (venta o anulada), dentro del rango y filtros.
     * Las de venta traen ademas lo cobrado de ellas. Una moneda distinta de USD no se suma: se cuenta aparte (clase otra_moneda).
     *
     * @param array{desde:?string,hasta:?string,linea:?string,cliente:?string} $filtro
     */
    public function filas(array $filtro, string $granularidad): Collection
    {
        $salida = collect();
        $formato = $granularidad === 'dia' ? '%Y-%m-%d' : '%Y-%m';
        foreach (self::FUENTES as $clave => $f) {
            if ($filtro['linea'] && $filtro['linea'] !== $clave) {
                continue;
            }
            foreach ($this->consulta($f, $filtro, $formato)->get() as $r) {
                $base = ['fuente' => $clave, 'cliente_id' => $r->cliente_id, 'periodo' => $r->periodo, 'n' => (int) $r->n];
                if ($r->moneda !== 'USD') {
                    $salida->push($base + ['clase' => 'otra_moneda', 'total' => 0.0, 'cobrado' => 0.0]);
                    continue;
                }
                in_array($r->estado, $f['venta'], true) && $salida->push($base + ['clase' => 'venta', 'total' => (float) $r->total, 'cobrado' => (float) $r->cobrado]);
                $r->estado === 'anulada' && $salida->push($base + ['clase' => 'anulada', 'total' => (float) $r->total, 'cobrado' => 0.0]);
            }
        }

        return $salida;
    }

    /** Arma la consulta de una fuente con su forma de calcular lo cobrado y los filtros de fecha y cliente. */
    private function consulta(array $f, array $filtro, string $formato)
    {
        $fecha = $this->fecha($f);
        $cobrado = match ($f['cobranza']) {
            'cobros' => "sum(case when e.codigo = 'cobrada' then l.total else least(coalesce(cb.c, 0), l.total) end)",
            'estado' => "sum(case when e.codigo = 'pagada' then l.total else 0 end)",
            default => '0',
        };
        $q = DB::table($f['tabla'] . ' as l')->join('estados as e', 'e.id', '=', 'l.estado_id');
        if ($f['cobranza'] === 'cobros') {
            // Cobros vigentes de cada liquidacion aerea (los anulados no cuentan).
            $q->leftJoin(DB::raw("(select ac.liquidacion_id, sum(ac.monto) as c from aereo_cobros ac join estados ee on ee.id = ac.estado_id and ee.codigo = 'vigente' group by ac.liquidacion_id) cb"), 'cb.liquidacion_id', '=', 'l.id');
        }
        $q->selectRaw("l.cliente_id, date_format({$fecha}, '{$formato}') as periodo, e.codigo as estado, l.moneda, count(*) as n, sum(l.total) as total, {$cobrado} as cobrado")
            ->groupBy('l.cliente_id', 'periodo', 'e.codigo', 'l.moneda');
        $filtro['desde'] && $q->whereRaw("date({$fecha}) >= ?", [$filtro['desde']]);
        $filtro['hasta'] && $q->whereRaw("date({$fecha}) <= ?", [$filtro['hasta']]);
        $filtro['cliente'] && $q->whereIn('l.cliente_id', DB::table('clientes')->where('nombre', 'like', '%' . $filtro['cliente'] . '%')->select('id'));

        return $q;
    }

    /**
     * Lo que esta en borrador (o revisado) y todavia no es venta: la cartera por emitir DE HOY. No depende del rango de fechas
     * porque un borrador puede no tener fecha comercial. Devuelve cantidad, total y el aporte de cada linea.
     */
    public function porEmitir(?string $linea, ?string $cliente): array
    {
        $lineas = [];
        foreach (self::FUENTES as $clave => $f) {
            if ($linea && $linea !== $clave) {
                continue;
            }
            $q = DB::table($f['tabla'] . ' as l')->join('estados as e', 'e.id', '=', 'l.estado_id')->whereIn('e.codigo', $f['borrador'])->where('l.moneda', 'USD');
            $cliente && $q->whereIn('l.cliente_id', DB::table('clientes')->where('nombre', 'like', '%' . $cliente . '%')->select('id'));
            $r = $q->selectRaw('count(*) as n, coalesce(sum(l.total), 0) as total')->first();
            $r->n && $lineas[$clave] = ['etiqueta' => $f['etiqueta'], 'n' => (int) $r->n, 'total' => (float) $r->total];
        }

        return ['n' => array_sum(array_column($lineas, 'n')), 'total' => array_sum(array_column($lineas, 'total')), 'lineas' => $lineas];
    }
}
