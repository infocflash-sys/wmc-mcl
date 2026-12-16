<?php

namespace App\Console\Conciliacion;

use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE SCREENINGS: pasa el estado y el detalle de screening de cada booking de la referencia (`screening_estado`,
 * `screening_piezas_total` y `screening_details_*`) a `aereo_screenings`. Piezas verificadas = cantidad de ids de `screening_events`
 * (lista de piezas leidas). El certificado vive en Firebase Storage y no se descarga aqui.
 */
class ConciliaScreenings
{
    private const ESTADOS = ['complete' => 'completo', 'partial' => 'parcial', 'error' => 'error', 'pending' => 'pendiente'];

    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Crea un screening por booking que tenga estado en la referencia. */
    public function ejecutar(): void
    {
        $existentes = $this->ctx->mapaDe('aereo_screenings');
        $bookings = $this->ctx->mapaDe('aereo_bookings');
        $filas = [];
        foreach (DB::table('aereo_bookings_firebase')->whereNotNull('screening_estado')->orderBy('id')->get() as $b) {
            if (isset($existentes[$b->id_origen])) {
                $this->ctx->contar('aereo_screenings', 'ya_existian');
                continue;
            }
            $bookingId = $bookings[$b->id_origen] ?? null;
            if ($bookingId === null) {
                $this->ctx->pendiente('screening', $b->id_origen, 'screening_sin_booking', 'El booking del screening no se concilio.');
                continue;
            }
            $eventos = json_decode((string) $b->screening_events, true);
            $total = (int) $b->screening_piezas_total;
            $verificadas = is_array($eventos) ? min(count($eventos), $total ?: count($eventos)) : 0;
            $fecha = $b->screening_details_fecha ? trim($b->screening_details_fecha . ' ' . ($b->screening_details_hora ?: '00:00')) : null;
            $filas[] = [
                'booking_id' => $bookingId, 'piezas_total' => $total, 'piezas_verificadas' => $verificadas, 'revisado_en' => Normaliza::fechaUtc($fecha),
                'mawb' => $b->screening_details_mawb ? substr($b->screening_details_mawb, 0, 24) : null, 'awb' => $b->screening_details_awb ? substr($b->screening_details_awb, 0, 24) : null,
                'uld' => $b->screening_details_uld ? substr($b->screening_details_uld, 0, 40) : null, 'piezas_revisadas' => $b->screening_details_piezas !== null && $b->screening_details_piezas !== '' ? (int) $b->screening_details_piezas : null,
                'equipo_screening' => $b->screening_details_phantom_screener ? substr($b->screening_details_phantom_screener, 0, 120) : null,
                'representante_mcl' => $b->screening_details_mcl_representante ? substr($b->screening_details_mcl_representante, 0, 120) : null,
                'estado_id' => $this->ctx->estado('screening', self::ESTADOS[$b->screening_estado] ?? 'pendiente'), 'origen_id' => $b->id_origen,
                'created_at' => now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('aereo_screenings', $filas, 200);
    }
}
