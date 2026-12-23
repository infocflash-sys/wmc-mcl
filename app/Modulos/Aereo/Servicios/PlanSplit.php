<?php

namespace App\Modulos\Aereo\Servicios;

/**
 * PLAN DE REPARTO DE UN SPLIT (calculo puro, no escribe nada). Replica `planificarReparto` de MCL (shared/splitReception.js):
 *  1. EL BOOKING MANDA: piezas y peso de cada tramo salen de la guia, no se recalculan desde lo contado.
 *  2. No se reparte si: hay menos de 2 tramos, no hay piezas contadas, lo contado no suma lo declarado, o los tramos pesan
 *     muy distinto por bulto (maximo / minimo > 1,5: el booking esta mal y repartir daria el doble de kilos a un bulto).
 *  3. Reparto SECUENCIAL en el orden de los tramos (los bultos son intercambiables): peso por bulto = peso / piezas, con 2 decimales.
 *  4. Las diferencias de centavos se AVISAN, no se corrigen con un ajuste inventado.
 */
class PlanSplit
{
    /** Relacion maxima entre el kg por bulto mas alto y el mas bajo de los tramos. */
    public const RELACION_MAX_KG_BULTO = 1.5;

    /**
     * @param array<int,array{guia_id:int,awb:string,piezas:int,peso:float}> $tramos padre primero
     * @param array<int,int> $bultoIds ids de los bultos contados, en el orden en que se reparten
     * @return array{ok:bool,error:?string,avisos:array,tramos:array}
     */
    public static function calcular(array $tramos, array $bultoIds): array
    {
        $vacio = ['ok' => false, 'avisos' => [], 'tramos' => []];
        if (count($tramos) < 2) {
            return $vacio + ['error' => 'Esta guía no tiene tramos de split que repartir.'];
        }
        $total = array_sum(array_column($tramos, 'piezas'));
        if (count($bultoIds) === 0) {
            return $vacio + ['error' => 'Todavía no hay piezas contadas. Se reparte cuando bodega cuente.'];
        }
        if (count($bultoIds) !== $total) {
            return $vacio + ['error' => 'Hay ' . count($bultoIds) . " piezas contadas y las guías suman {$total}."];
        }
        $kgBulto = array_map(fn ($t) => $t['peso'] / $t['piezas'], array_filter($tramos, fn ($t) => $t['piezas'] > 0));
        if (count($kgBulto) > 1 && min($kgBulto) > 0 && max($kgBulto) / min($kgBulto) > self::RELACION_MAX_KG_BULTO) {
            return $vacio + ['error' => 'Los tramos no pesan parecido por bulto (' . implode(' · ', array_map(fn ($t) => $t['awb'] . ' ' . number_format($t['peso'] / max(1, $t['piezas']), 2) . ' kg/bulto', $tramos)) . ').'];
        }

        return self::repartir($tramos, $bultoIds);
    }

    /** Asigna a cada tramo los bultos que le tocan, renumerados desde 1, con su peso por bulto, y avisa las diferencias de centavos. */
    private static function repartir(array $tramos, array $bultoIds): array
    {
        $cursor = 0;
        $avisos = [];
        $plan = [];
        foreach ($tramos as $t) {
            $mios = array_slice($bultoIds, $cursor, $t['piezas']);
            $cursor += $t['piezas'];
            $porPieza = $t['piezas'] > 0 ? round($t['peso'] / $t['piezas'], 2) : 0.0;
            $suma = $porPieza * count($mios);
            if (abs($suma - round($t['peso'], 2)) > 0.05) {
                $avisos[] = "{$t['awb']}: las piezas suman " . number_format($suma, 2) . " y la guía dice " . number_format($t['peso'], 2);
            }
            $plan[] = $t + ['peso_bulto' => $porPieza, 'bultos' => array_map(fn ($id, $i) => ['id' => $id, 'numero' => $i + 1], $mios, array_keys($mios))];
        }

        return ['ok' => true, 'error' => null, 'avisos' => $avisos, 'tramos' => $plan];
    }

    /** Codigo de barras de un bulto: numero de warehouse + numero de pieza con 3 digitos si el tramo tiene 100 o mas piezas, si no 2. */
    public static function codigoBarras(string $warehouse, int $numeroPieza, int $totalPiezas): string
    {
        return $warehouse . str_pad((string) $numeroPieza, $totalPiezas >= 100 ? 3 : 2, '0', STR_PAD_LEFT);
    }
}
