<?php

namespace Database\Seeders;

use App\Modulos\Administracion\Modelos\Numeracion;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * NUMERO DE WAREHOUSE (WR): contador de 10 digitos que continua el de MCL (`config/air_warehouse_sequence`, current = 2776 al 23/12/2026)
 * o, si ya hay WR asignados aqui por encima de ese valor, el mayor + 1. Idempotente: no pisa un contador que ya avanzo.
 */
class SplitGuiasSeeder extends Seeder
{
    /** Crea la numeracion `warehouse` si no existe. */
    public function run(): void
    {
        $mayor = (int) DB::table('aereo_recepciones')->max(DB::raw('cast(numero_warehouse as unsigned)'));
        Numeracion::firstOrCreate(['codigo' => 'warehouse'], [
            'nombre' => 'Número de warehouse (WR)', 'descripcion' => 'Correlativo de recepción en bodega; el código de barras de cada bulto lleva este número.',
            'prefijo' => '', 'longitud' => 10, 'siguiente_numero' => max(2777, $mayor + 1), 'estado_id' => Estado::idDe('numeracion', 'activo'),
        ]);
    }
}
