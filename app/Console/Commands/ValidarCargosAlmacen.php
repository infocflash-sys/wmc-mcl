<?php

namespace App\Console\Commands;

use App\Modulos\Almacen\Modelos\AlmCargo;
use App\Modulos\Almacen\Modelos\Despacho;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Almacen\Servicios\ServicioCargosAlmacen;
use Illuminate\Console\Command;

/*
 * VALIDACION DE LOS CARGOS DE ALMACEN CONTRA LA REFERENCIA. Para cada recibo y despacho con cargos reales, calcula los cargos automaticos que
 * propone `ServicioCargosAlmacen` y los compara con los de la referencia (nombre, cantidad y precio). Solo lectura. Lo que no coincide queda a la vista.
 *   php artisan almacen:validar-cargos [--detalle=N]
 */
class ValidarCargosAlmacen extends Command
{
    protected $signature = 'almacen:validar-cargos {--detalle=12}';
    protected $description = 'Compara los cargos automaticos de almacen con los reales de la referencia (solo lectura).';

    /** Recorre recibos y despachos con cargos y arma el informe. */
    public function handle(ServicioCargosAlmacen $s): int
    {
        $t = ['unidades' => 0, 'cargos_reales' => 0, 'iguales' => 0, 'faltan' => 0, 'sobran' => 0];
        $malos = [];
        $comparar = function (string $campo, $unidad, array $propuestos, string $evento) use (&$t, &$malos, $s) {
            $reales = AlmCargo::withoutGlobalScopes()->where($campo, $unidad->id)->where('evento', $evento)->where('manual', false)->whereNotNull('tarifa_id')->get()->concat(
                AlmCargo::withoutGlobalScopes()->where($campo, $unidad->id)->where('evento', $evento)->where('manual', false)->whereNull('tarifa_id')->where('nombre', 'not like', 'Storage%')->get());
            $t['unidades']++;
            $t['cargos_reales'] += $reales->count();
            $usados = [];
            foreach ($reales as $r) {
                $hit = collect($propuestos)->first(fn ($p) => $p[0]->nombre === $r->nombre && abs($p[1] - (float) $r->cantidad) < 0.01 && abs($s->precioPara((int) $r->cliente_id, $p[0])[0] - (float) $r->precio) < 0.001);
                $hit ? ($t['iguales']++ && ($usados[$r->nombre] = 1)) : ($t['faltan']++ && ($malos[] = [$campo . ' ' . $unidad->id, $r->nombre, (float) $r->cantidad, (float) $r->precio]));
            }
            $t['sobran'] += collect($propuestos)->filter(fn ($p) => ! $reales->contains('nombre', $p[0]->nombre))->count();
        };
        foreach (Recibo::withoutGlobalScopes()->whereHas('cargos')->get() as $r) {
            $comparar('recibo_id', $r, $s->propuestosDeRecepcion($r), 'recepcion');
        }
        foreach (Despacho::withoutGlobalScopes()->whereHas('cargos')->get() as $d) {
            $comparar('despacho_id', $d, $s->propuestosDeDespacho($d), 'despacho');
        }
        $this->info(json_encode($t) . sprintf('  coincidencia de cargos reales: %.2f %%', $t['cargos_reales'] ? 100 * $t['iguales'] / $t['cargos_reales'] : 0));
        foreach (array_slice($malos, 0, (int) $this->option('detalle')) as $m) {
            $this->line(implode(' | ', $m));
        }

        return self::SUCCESS;
    }
}
