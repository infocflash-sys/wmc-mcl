<?php

namespace App\Nucleo\Estados;

use Illuminate\Support\Facades\DB;

/**
 * Ayuda para que cada modulo declare, en su propio seeder, los estados de sus entidades y la maquina
 * de estados (transiciones permitidas). Idempotente: se puede repetir sin duplicar ni borrar nada.
 *
 * Uso:
 *   DeclaradorEstados::declarar('vuelo',
 *       ['abierto' => 'Abierto', 'cerrado' => 'Cerrado'],
 *       [['abierto', 'cerrado']],
 *   );
 */
class DeclaradorEstados
{
    /**
     * @param string                $entidad     tipo de elemento (ej. 'vuelo')
     * @param array<string,string>  $estados     codigo => nombre para mostrar
     * @param array<int,array>      $transiciones pares [origen, destino] permitidos
     * @param bool                  $requiereMotivo si cada cambio exige motivo
     * @param array<int,string>     $finales     codigos de estados finales (de los que no se vuelve)
     */
    public static function declarar(string $entidad, array $estados, array $transiciones, bool $requiereMotivo = true, array $finales = []): void
    {
        foreach ($estados as $codigo => $nombre) {
            Estado::firstOrCreate(
                ['entidad' => $entidad, 'codigo' => $codigo],
                ['nombre' => $nombre, 'es_final' => in_array($codigo, $finales, true), 'es_sistema' => true],
            );
        }

        foreach ($transiciones as [$desde, $hacia]) {
            DB::table('estado_transiciones')->insertOrIgnore([
                'estado_origen_id' => Estado::idDe($entidad, $desde), 'estado_destino_id' => Estado::idDe($entidad, $hacia),
                'entidad' => $entidad, 'requiere_motivo' => $requiereMotivo, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
