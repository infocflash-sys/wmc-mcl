<?php

namespace App\Modulos\Aereo\Servicios;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * CRUCE GUIAS <-> CARGOS (lo que en MCL hace el agente `crossCheck` cada noche). Para cada guia DESPACHADA de un cliente real compara
 * contra los cargos activos que tiene y la clasifica en una sola categoria, en este orden de gravedad:
 *   - sin_cargo:          viajo y nadie le genero cargos (ingreso que se puede estar perdiendo);
 *   - vuelo_distinto:     tiene cargos, pero alguno apunta a un vuelo distinto del que viajo la guia (se cobraria en el vuelo equivocado);
 *   - cargo_sin_factura:  tiene cargos y alguno sigue pendiente (aun no esta en una liquidacion emitida);
 *   - facturada:          todos sus cargos activos estan facturados.
 * Solo LEE y no corrige nada (igual que en la referencia): el resultado es un reporte para que una persona decida.
 */
class ServicioCruceGuiasCargos
{
    /** Categorias en orden de gravedad, con su rotulo para pantalla. */
    public const CATEGORIAS = [
        'sin_cargo' => 'Sin cargo',
        'vuelo_distinto' => 'Vuelo distinto al cobrado',
        'cargo_sin_factura' => 'Cargo sin factura',
        'facturada' => 'Facturada',
    ];

    /** Guias despachadas (opcionalmente de un cliente y desde una fecha de despacho) con su categoria y sus cifras. */
    public function guias(?int $clienteId = null, ?string $desde = null): Collection
    {
        $consulta = DB::table('aereo_guias as g')
            ->join('estados as eg', 'eg.id', '=', 'g.estado_id')->join('aereo_bookings as b', 'b.id', '=', 'g.booking_id')
            ->join('clientes as cl', 'cl.id', '=', 'b.cliente_id')->leftJoin('aereo_vuelos as v', 'v.id', '=', 'b.vuelo_id')
            ->where('eg.codigo', 'despachada')->where('cl.es_prueba', false)
            ->when($clienteId, fn ($q) => $q->where('b.cliente_id', $clienteId))
            ->when($desde, fn ($q) => $q->where('v.salida_programada', '>=', $desde))
            ->select('g.id', 'g.awb_normalizado', 'b.cliente_id', 'cl.nombre as cliente', 'b.vuelo_id', 'v.numero_vuelo');
        $guias = $consulta->get();
        $cargos = DB::table('aereo_cargos as c')->join('estados as ec', 'ec.id', '=', 'c.estado_id')
            ->whereIn('c.guia_id', $guias->pluck('id'))->where('c.es_activo', 1)
            ->select('c.guia_id', 'c.vuelo_id', 'c.monto', 'ec.codigo as estado')->get()->groupBy('guia_id');

        return $guias->map(function ($g) use ($cargos) {
            $propios = $cargos->get($g->id, collect());
            $g->cargos = $propios->count();
            $g->monto = (float) $propios->sum('monto');
            $g->categoria = $this->categoriaDe($g, $propios);

            return $g;
        });
    }

    /** Aplica el orden de gravedad a una guia y sus cargos activos. */
    private function categoriaDe(object $guia, Collection $cargos): string
    {
        if ($cargos->isEmpty()) {
            return 'sin_cargo';
        }
        if ($cargos->contains(fn ($c) => $c->vuelo_id !== null && $guia->vuelo_id !== null && (int) $c->vuelo_id !== (int) $guia->vuelo_id)) {
            return 'vuelo_distinto';
        }

        return $cargos->contains(fn ($c) => $c->estado === 'pendiente') ? 'cargo_sin_factura' : 'facturada';
    }

    /** Resumen por cliente: cuantas guias hay en cada categoria (para la tabla de arriba del reporte). */
    public function resumen(Collection $guias): Collection
    {
        return $guias->groupBy('cliente')->map(function ($g) {
            $fila = ['total' => $g->count()];
            foreach (array_keys(self::CATEGORIAS) as $c) {
                $fila[$c] = $g->where('categoria', $c)->count();
            }

            return $fila;
        })->sortByDesc(fn ($f) => $f['sin_cargo'] + $f['vuelo_distinto']);
    }
}
