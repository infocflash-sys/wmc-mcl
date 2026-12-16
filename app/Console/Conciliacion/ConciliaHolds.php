<?php

namespace App\Console\Conciliacion;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE HOLDS: pasa `aereo_holds_firebase` (172) a `aereo_holds`, colgados de la guia (booking + AWB). El estado de la
 * referencia se traduce a la secuencia confirmada por el usuario: informed→informado, photo_taken→foto_tomada,
 * pending_instruction→pendiente_instruccion, completed→completado. La foto es un archivo de Firebase Storage: no se descarga
 * (seria una lectura nueva a la referencia); su direccion queda en la replica. El usuario que dio la instruccion no se enlaza
 * (los usuarios de la referencia no se importan como usuarios de esta plataforma).
 */
class ConciliaHolds
{
    /** Estados del hold de la referencia => estados propios. */
    private const ESTADOS = ['informed' => 'informado', 'photo_taken' => 'foto_tomada', 'pending_instruction' => 'pendiente_instruccion', 'completed' => 'completado'];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Indice "bookingId|AWB" => id de guia (por AWB propio y por el del primer tramo). */
    private function indiceGuias(): array
    {
        $indice = [];
        foreach (DB::table('aereo_guias')->select('id', 'booking_id', 'awb_normalizado', 'awb_origen_normalizado')->cursor() as $g) {
            $indice["{$g->booking_id}|{$g->awb_normalizado}"] = $g->id;
            if ($g->awb_origen_normalizado) {
                $indice["{$g->booking_id}|{$g->awb_origen_normalizado}"] = $g->id;
            }
        }

        return $indice;
    }

    /** Fecha de la referencia (ya en datetime) o null. */
    private function fecha(?string $valor): ?Carbon
    {
        return $valor ? Carbon::parse($valor) : null;
    }

    /** Recorre los holds de la referencia y crea los que faltan, enlazados a su guia. */
    public function ejecutar(): void
    {
        $existentes = $this->ctx->mapaDe('aereo_holds');
        $bookings = $this->ctx->mapaDe('aereo_bookings');
        $guias = $this->indiceGuias();
        $filas = [];
        foreach (DB::table('aereo_holds_firebase')->orderBy('id')->get() as $h) {
            if (isset($existentes[$h->id_origen])) {
                $this->ctx->contar('aereo_holds', 'ya_existian');
                continue;
            }
            $guiaId = $guias[($bookings[$h->booking_id_origen ?? ''] ?? 0) . '|' . Normaliza::awb($h->awb_numero)] ?? null;
            if ($guiaId === null) {
                $this->ctx->pendiente('hold', $h->id_origen, 'hold_sin_guia', "AWB {$h->awb_numero}: no hay guia propia enlazable; solo queda en la replica.");
                continue;
            }
            $filas[] = [
                'guia_id' => $guiaId, 'tiene_bolsa' => (int) Normaliza::afirmativo($h->bolsa), 'tiene_caja' => (int) Normaliza::afirmativo($h->box),
                'notas_cbp' => $h->cbp_notas, 'liberado_por' => $h->cbp_released_por ? substr($h->cbp_released_por, 0, 120) : null,
                'liberado_en' => $this->fecha($h->cbp_released_en), 'instruccion' => $h->instruction === 'fly' ? 'volar' : null,
                'instruccion_en' => $this->fecha($h->instruction_en), 'vuelo_alterno_numero' => $h->fly_vuelo_numero ? substr($h->fly_vuelo_numero, 0, 30) : null,
                'vuelo_alterno_mawb' => $h->fly_mawb ? substr($h->fly_mawb, 0, 30) : null, 'vuelo_alterno_awb' => $h->fly_awb ? substr($h->fly_awb, 0, 30) : null,
                'vuelo_alterno_fecha' => $this->fecha($h->fly_fecha_hora),
                'estado_id' => $this->ctx->estado('hold', self::ESTADOS[$h->estado] ?? 'informado'), 'origen_id' => $h->id_origen,
                'created_at' => $this->fecha($h->creado_en) ?? now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('aereo_holds', $filas, 200);
    }
}
