<?php

namespace App\Console\Commands;

use App\Modulos\Avianca\Modelos\AviGuia;
use App\Modulos\Avianca\Modelos\Liquidacion;
use App\Modulos\Avianca\Servicios\ServicioLiquidacion;
use Illuminate\Console\Command;

/*
 * VALIDACION DE LA LIQUIDACION DE HANDLING CONTRA LA REFERENCIA. Para cada factura calculada de la referencia (con detalle) recalcula,
 * con las reglas de `ServicioLiquidacion`, el total de cada linea y las compara; tambien cuenta las guias que hoy se liquidarian y no
 * estaban en la factura (y al reves). Solo lectura. El arbitro es el dato real: lo que no coincide queda a la vista.
 *   php artisan avianca:validar [--detalle=N]
 */
class ValidarAvianca extends Command
{
    protected $signature = 'avianca:validar {--detalle=10}';
    protected $description = 'Compara el calculo de handling con las facturas reales de la referencia (solo lectura).';

    /** Recorre las liquidaciones calculadas y arma el informe. */
    public function handle(ServicioLiquidacion $servicio): int
    {
        $t = ['liquidaciones' => 0, 'lineas' => 0, 'iguales' => 0, 'sin_guia' => 0, 'guias_nuevas' => 0];
        $malas = [];
        $liqs = Liquidacion::where('origen_tipo', 'calculada')->whereHas('estado', fn ($e) => $e->where('codigo', '!=', 'anulada'))->whereHas('lineas')->with(['lineas', 'estado'])->get();
        foreach ($liqs as $liq) {
            $t['liquidaciones']++;
            $vuelos = $liq->vuelos()->pluck('vuelo_id');
            $vistas = [];
            foreach ($liq->lineas as $l) {
                $t['lineas']++;
                $g = AviGuia::where('awb_numero', $l->awb_numero)->whereIn('vuelo_id', $vuelos->filter())->whereHas('vuelo', fn ($v) => $v->where('numero_vuelo', $l->numero_vuelo))->first();
                if (! $g) {
                    $t['sin_guia']++;
                    continue;
                }
                $vistas[$g->id] = true;
                $mio = round($servicio->kilosFacturables($g) * (float) $l->tarifa_kg, 2);
                abs($mio - (float) $l->total) <= 0.02 ? $t['iguales']++ : $malas[] = [$liq->numero, $l->awb_numero, (float) $l->total, $mio];
            }
            $t['guias_nuevas'] += AviGuia::whereIn('vuelo_id', $vuelos->filter())->where('facturable', true)->whereNotIn('id', array_keys($vistas))->count();
        }
        $this->info(json_encode($t) . sprintf('  coincidencia: %.2f %%', $t['lineas'] ? 100 * $t['iguales'] / $t['lineas'] : 0));
        foreach (array_slice($malas, 0, (int) $this->option('detalle')) as $m) {
            $this->line(implode(' | ', $m));
        }

        return self::SUCCESS;
    }
}
