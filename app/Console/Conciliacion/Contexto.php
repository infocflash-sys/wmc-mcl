<?php

namespace App\Console\Conciliacion;

use App\Nucleo\Estados\Estado;
use Illuminate\Support\Facades\DB;

/*
 * CONTEXTO COMPARTIDO de una corrida de conciliacion: lleva la cuenta de lo creado, junta los "pendientes" (datos que
 * no encajaron limpio o que se normalizaron por una suposicion) y ofrece utilidades de escritura por lotes.
 * Todas las etapas (maestros, vuelos, bookings, recepciones, bultos, holds) lo usan para no repetir codigo.
 */
class Contexto
{
    /** Contadores por tabla: creadas, ya_existian, pendientes. Se guardan en el resumen de la corrida. */
    public array $resumen = [];

    /** Pendientes a la espera de grabarse (se vuelcan por lotes). */
    private array $pendientes = [];

    /** Alias de vuelos fusionados: id de origen de un vuelo duplicado => id del vuelo que lo absorbio. */
    public array $aliasVuelos = [];

    /** Crea el contexto de una corrida ya registrada en `conciliacion_corridas`. */
    public function __construct(public readonly int $corridaId)
    {
    }

    /** Id del estado `entidad/codigo` (con memoria, para no consultar 260.000 veces). */
    public function estado(string $entidad, string $codigo): int
    {
        return Estado::idDe($entidad, $codigo);
    }

    /** Suma `$n` al contador `$clave` de la tabla (creadas, ya_existian, pendientes...). */
    public function contar(string $tabla, string $clave, int $n = 1): void
    {
        $this->resumen[$tabla][$clave] = ($this->resumen[$tabla][$clave] ?? 0) + $n;
    }

    /** Anota un dato que requiere revision humana o que se normalizo por una suposicion (nunca frena la carga). */
    public function pendiente(string $entidad, ?string $origen, string $motivo, string $detalle = ''): void
    {
        $this->pendientes[] = [
            'corrida_id' => $this->corridaId, 'entidad' => $entidad, 'origen_id' => $origen, 'motivo' => $motivo,
            'detalle' => mb_substr($detalle, 0, 1000), 'created_at' => now(), 'updated_at' => now(),
        ];
        $this->contar($entidad, 'pendientes:' . $motivo);
        if (count($this->pendientes) >= 2000) {
            $this->volcarPendientes();
        }
    }

    /** Graba en la base los pendientes acumulados. */
    public function volcarPendientes(): void
    {
        foreach (array_chunk($this->pendientes, 500) as $lote) {
            DB::table('conciliacion_pendientes')->insert($lote);
        }
        $this->pendientes = [];
    }

    /** Inserta filas por lotes (una consulta por lote) y devuelve cuantas inserto. */
    public function insertar(string $tabla, array $filas, int $tamano = 1000): int
    {
        foreach (array_chunk($filas, $tamano) as $lote) {
            DB::table($tabla)->insert($lote);
        }
        $this->contar($tabla, 'creadas', count($filas));

        return count($filas);
    }

    /** Mapa `origen_id => id` de las filas de la tabla que ya vienen de la referencia (para resolver relaciones y repetir sin duplicar). */
    public function mapaDe(string $tabla): array
    {
        return DB::table($tabla)->whereNotNull('origen_id')->pluck('id', 'origen_id')->all();
    }

    /** Fecha de auditoria comun a las filas creadas por la conciliacion. */
    public function sello(): array
    {
        return ['created_at' => now(), 'updated_at' => now()];
    }
}
