<?php

namespace App\Modulos\Transporte\Servicios;

use App\Modulos\Transporte\Modelos\Tarifa;
use Carbon\CarbonInterface;

/**
 * COSTO ESTIMADO DEL TRANSPORTE TERCERIZADO segun la tarifa vigente del proveedor. Reglas contrastadas con la referencia (KPI de transporte):
 *  - GEO, entrega (viaje con ULD): max(minimo_viaje, ULD x pmc_entrega). Coincide en 29 de 29 entregas de MCL.
 *  - GEO, recogida: BUP = bup x unidades; LOOSE = kg x loose_kg (redondeado al centavo, 576 de 576 lineas iguales); el viaje paga al menos
 *    minimo_viaje y la diferencia es el "minimo" (205 de 239 viajes iguales al centavo, el resto difiere 1-2 centavos por redondeo).
 *  - COT, semanal: fijo_semanal + camiones de mas x camion_adicional_dia - camiones contratados no usados x camion_adicional_dia
 *    + viajes fuera de horario x viaje_fuera_horario - descuento_semanal. Es la regla escrita en la nota de la tarifa (Diego, 11/11);
 *    NO se pudo validar contra datos porque MCL no calcula el costo de COT por viaje (siempre 0). Dia 1..7 como en la tarifa.
 * Todo en la moneda de la tarifa (USD) con dos decimales.
 */
class CostoTransporte
{
    /** Valores (clave => numero) de la tarifa vigente del proveedor en la fecha, o null si no hay. */
    public function reglas(string $codigoProveedor, CarbonInterface $fecha): ?array
    {
        $t = Tarifa::whereHas('proveedor', fn ($p) => $p->where('codigo', $codigoProveedor))
            ->whereDate('vigente_desde', '<=', $fecha)->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', $fecha))
            ->orderByDesc('vigente_desde')->first();

        return $t ? $t->reglas()->get()->pluck('valor', 'clave')->map(fn ($v) => (float) $v)->all() + ['_tarifa' => $t->codigo] : null;
    }

    /** GEO, entrega: ULD x precio por ULD, con el minimo por viaje. */
    public function entregaGeo(int $ulds, array $r): float
    {
        return round(max($r['minimo_viaje'], $ulds * $r['pmc_entrega']), 2);
    }

    /**
     * GEO, recogida de un viaje. Recibe lineas [['tipo' => 'BUP'|'LOOSE', 'kg' => x, 'unidades' => n]]. Devuelve variable por linea,
     * variable total, ajuste por minimo y total del viaje.
     */
    public function recogidaGeo(array $lineas, array $r): array
    {
        $variables = array_map(fn ($l) => $l['tipo'] === 'BUP' ? round($r['bup'] * max(1, (int) ($l['unidades'] ?? 1)), 2) : round(($l['kg'] ?? 0) * $r['loose_kg'], 2), $lineas);
        $variable = round(array_sum($variables), 2);
        $minimo = $lineas ? round(max(0, $r['minimo_viaje'] - $variable), 2) : 0.0;

        return ['por_linea' => $variables, 'variable' => $variable, 'minimo' => $minimo, 'total' => round($variable + $minimo, 2)];
    }

    /**
     * COT, liquidacion estimada de una semana. $usados = camiones usados por dia (indices 1..7); $fueraDeHorario = viajes fuera del horario del chofer.
     * Los dias con camiones contratados no usados se descuentan hasta el minimo de camiones fijos; los de mas se cobran como adicionales.
     */
    public function semanalCot(array $usados, int $fueraDeHorario, array $r): array
    {
        $extra = $noUsados = 0;
        for ($d = 1; $d <= 7; $d++) {
            $contratados = (int) ($r["contratados_$d"] ?? $r['camiones_base']);
            $fijos = (int) ($r["fijos_$d"] ?? $contratados);
            $u = (int) ($usados[$d] ?? 0);
            $extra += max(0, $u - $contratados);
            $noUsados += max(0, $contratados - max($u, $fijos));
        }
        $adicional = round($extra * $r['camion_adicional_dia'], 2);
        $descNoUsado = round($noUsados * $r['camion_adicional_dia'], 2);
        $fuera = round($fueraDeHorario * $r['viaje_fuera_horario'], 2);

        return ['fijo' => $r['fijo_semanal'], 'adicionales' => $adicional, 'no_usados' => -$descNoUsado, 'fuera_horario' => $fuera, 'descuento' => -$r['descuento_semanal'],
            'total' => round($r['fijo_semanal'] + $adicional - $descNoUsado + $fuera - $r['descuento_semanal'], 2)];
    }
}
