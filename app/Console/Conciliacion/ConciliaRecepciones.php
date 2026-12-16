<?php

namespace App\Console\Conciliacion;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE RECEPCIONES: pasa `aereo_recepciones_firebase` (2.675) a `aereo_recepciones`, cada una colgada de su guia.
 * Una recepcion de la referencia sin guia en el booking (los 304 bookings sin lineas AWB) crea la guia a partir de la propia
 * recepcion. Las recepciones sin booking (50, defecto #8 de la referencia) no se pueden enlazar: quedan solo en la replica y
 * anotadas como pendientes, junto con sus bultos.
 */
class ConciliaRecepciones
{
    /** Indice "bookingId|AWB" => id de guia, por cualquiera de los dos AWB de la guia. */
    private array $guias = [];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Arma el indice de guias ya existentes (por su AWB propio y por el del primer tramo). */
    private function indexarGuias(): void
    {
        foreach (DB::table('aereo_guias')->select('id', 'booking_id', 'awb_normalizado', 'awb_origen_normalizado')->cursor() as $g) {
            $this->guias["{$g->booking_id}|{$g->awb_normalizado}"] = $g->id;
            if ($g->awb_origen_normalizado) {
                $this->guias["{$g->booking_id}|{$g->awb_origen_normalizado}"] = $g->id;
            }
        }
    }

    /** Estado de la recepcion propia segun la referencia (`estado` y cierre forzado). */
    private function estadoRecepcion(object $r): string
    {
        return match (true) {
            $r->estado === 'complete' && $r->force_cerrado => 'forzada',
            $r->estado === 'complete' => 'completa',
            $r->estado === 'in_physical' => 'en_fisica',
            default => 'pendiente_fisica',
        };
    }

    /** Crea la guia que faltaba a partir de los datos de la recepcion y la registra en el indice; devuelve su id. */
    private function guiaDesdeRecepcion(object $r, int $bookingId, string $awb): int
    {
        $otro = Normaliza::awb($r->awb_1st_leg) ?: Normaliza::awb($r->awb_2nd_leg);
        $estado = $this->estadoRecepcion($r) === 'completa' || $this->estadoRecepcion($r) === 'forzada' ? 'recibida' : ($r->estado === 'in_physical' ? 'recibida_parcial' : 'pendiente');
        $id = DB::table('aereo_guias')->insertGetId([
            'booking_id' => $bookingId, 'awb_normalizado' => $awb, 'awb_origen_normalizado' => $otro && $otro !== $awb ? $otro : null,
            'piezas_declaradas' => max(0, (int) $r->piezas), 'peso_bruto_kg' => max(0, (float) $r->peso), 'peso_cobrable_kg' => max(0, (float) $r->cobrable_peso),
            'tiene_mercancia_peligrosa' => (int) $r->has_mercancia_peligrosa, 'tiene_baterias_litio' => (int) $r->has_baterias_litio,
            'estado_id' => $this->ctx->estado('guia', $estado), 'origen_id' => "rec:{$r->id_origen}",
        ] + $this->ctx->sello());
        $this->ctx->contar('aereo_guias', 'creadas');
        $this->ctx->pendiente('guia', "rec:{$r->id_origen}", 'guia_creada_desde_recepcion', "El booking no traia la linea del AWB {$awb}: se crea desde la recepcion.");
        $this->guias["{$bookingId}|{$awb}"] = $id;

        return $id;
    }

    /** Recorre las recepciones de la referencia y crea las que faltan, enlazadas a su guia. */
    public function ejecutar(): void
    {
        $this->indexarGuias();
        $existentes = $this->ctx->mapaDe('aereo_recepciones');
        $bookings = $this->ctx->mapaDe('aereo_bookings');
        $tipos = DB::table('aereo_tipos_carga')->pluck('id', 'codigo');
        $filas = [];
        foreach (DB::table('aereo_recepciones_firebase')->orderBy('id')->get() as $r) {
            if (isset($existentes[$r->id_origen])) {
                $this->ctx->contar('aereo_recepciones', 'ya_existian');
                continue;
            }
            $bookingId = $bookings[$r->booking_id_origen ?? ''] ?? null;
            $awb = Normaliza::awb($r->awb_normalized) ?: Normaliza::awb($r->awb_numero) ?: Normaliza::awb($r->awb_2nd_leg) ?: Normaliza::awb($r->awb_1st_leg);
            if ($bookingId === null || $awb === null) {
                $this->ctx->pendiente('recepcion', $r->id_origen, $bookingId === null ? 'recepcion_sin_booking' : 'recepcion_sin_awb', "AWB {$r->awb_numero}: solo queda en la replica de Firebase.");
                continue;
            }
            $guiaId = $this->guias["{$bookingId}|{$awb}"] ?? $this->guiaDesdeRecepcion($r, $bookingId, $awb);
            $filas[] = [
                'guia_id' => $guiaId, 'tipo_carga_id' => $tipos[$r->cargo_tipo] ?? $tipos['loose'], 'observaciones' => $r->observaciones,
                'estado_id' => $this->ctx->estado('recepcion', $this->estadoRecepcion($r)), 'origen_id' => $r->id_origen,
                'created_at' => $r->creado_en ? Carbon::parse($r->creado_en) : now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('aereo_recepciones', $filas, 500);
    }
}
