<?php

namespace App\Console\Commands;

use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Servicios\ServicioCargos;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/*
 * VALIDACION DEL MOTOR DE CARGOS CONTRA LA PRODUCCION DE MCL. Por cada guia con cargos automaticos reales (`fact_cargos`) calcula lo que
 * emitiria `ServicioCargos::lineasPara` a la fecha de despacho y compara linea por linea (nombre, cantidad y total). Solo lectura: no graba
 * nada. El resultado es el arbitro de las reglas: lo que no coincide queda a la vista, no se "arregla" suponiendo reglas.
 *   php artisan cargos:validar [--desde=YYYY-MM-DD] [--detalle=N]
 */
class ValidarCargos extends Command
{
    protected $signature = 'cargos:validar {--desde=2000-01-01} {--detalle=25} {--ver}';
    protected $description = 'Compara los cargos que calcula el motor con los cargos reales de la produccion de MCL (solo lectura).';

    /** Recorre las guias con cargos reales y arma el informe. */
    public function handle(): int
    {
        $reales = DB::table('fact_cargos as f')
            ->join('aereo_guias as g', 'g.origen_id', '=', DB::raw("concat(substring_index(f.facturacion_unidad_id_origen, '__', 1), ':', regexp_replace(if(coalesce(f.awb_2nd_leg, '') <> '', f.awb_2nd_leg, f.awb_1st_leg), '[^0-9]', ''))"))
            ->where(['f.fuente' => 'auto', 'f.scope' => 'awb'])->where('f.despachado_en', '>=', $this->option('desde'))
            ->get(['g.id as guia_id', 'f.cliente_nombre', 'f.cargo_nombre', 'f.cantidad', 'f.tarifa', 'f.total', 'f.despachado_en'])->groupBy('guia_id');
        $t = ['guias' => 0, 'guias_exactas' => 0, 'ok' => 0, 'cantidad' => 0, 'precio' => 0, 'falta' => 0, 'sobra' => 0];
        $malas = [];
        foreach ($reales as $guiaId => $lineas) {
            $guia = Guia::withoutGlobalScopes()->find($guiaId);
            $fecha = Carbon::parse($lineas->first()->despachado_en);
            $motor = collect(ServicioCargos::lineasPara($guia, $fecha))->keyBy('nombre_cargo');
            $t['guias']++;
            $exacta = true;
            foreach ($lineas as $l) {
                $m = $motor->pull($l->cargo_nombre);
                $estado = ! $m ? 'falta' : (abs($m['cantidad'] - (float) $l->cantidad) > 0.01 ? 'cantidad' : (abs($m['monto'] - (float) $l->total) > 0.01 ? 'precio' : 'ok'));
                $t[$estado]++;
                $exacta = $exacta && $estado === 'ok';
                $estado !== "ok" && $malas[] = [$estado, $l->cliente_nombre . " [" . ($guia->booking->vuelo->aerolinea->nombre ?? "?") . " " . $guia->tipoCargaEfectivo() . "]", $l->cargo_nombre, (float) $l->cantidad, (float) $l->tarifa, (float) $l->total, $m['cantidad'] ?? null, $m['tarifa'] ?? null, $m["monto"] ?? null, $guiaId];
            }
            foreach ($motor as $nombre => $m) {
                $t['sobra']++;
                $exacta = false;
                $malas[] = ["sobra", ($guia->booking->cliente->nombre ?? "?") . " [" . ($guia->booking->vuelo->aerolinea->nombre ?? "?") . " " . $guia->tipoCargaEfectivo() . "]", $nombre, null, null, null, $m['cantidad'], $m['tarifa'], $m['monto'], $guiaId];
            }
            $t['guias_exactas'] += $exacta ? 1 : 0;
        }
        $lineas = $t['ok'] + $t['cantidad'] + $t['precio'] + $t['falta'];
        $this->info(sprintf('Guias: %d (exactas %d = %.1f %%). Lineas reales: %d -> coinciden %d (%.1f %%), cantidad distinta %d, precio distinto %d, faltan en el motor %d; sobran %d.',
            $t['guias'], $t['guias_exactas'], 100 * $t['guias_exactas'] / max(1, $t['guias']), $lineas, $t['ok'], 100 * $t['ok'] / max(1, $lineas), $t['cantidad'], $t['precio'], $t['falta'], $t['sobra']));
        $resumen = collect($malas)->groupBy(fn ($m) => "{$m[0]} | {$m[1]} | {$m[2]}")->map->count()->sortDesc()->take((int) $this->option('detalle'));
        foreach ($resumen as $clave => $n) {
            $this->line("  {$n} x {$clave}");
        }
        if ($this->option("ver")) {
            foreach (array_slice($malas, 0, (int) $this->option("detalle")) as $m) {
                $this->line("  " . json_encode($m, JSON_UNESCAPED_UNICODE));
            }
        }

        return self::SUCCESS;
    }
}
