<?php

namespace App\Console\Conciliacion;

use App\Modulos\Aereo\Modelos\Guia;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE BOOKINGS Y GUIAS: pasa `aereo_bookings_firebase` (1.148) a `aereo_bookings` y reparte las lineas AWB que
 * cada booking trae dentro (`awb_lineas`, 3.337) como filas de `aereo_guias`. En la referencia el booking siempre figura como
 * "submitted"; aqui su estado se DERIVA de sus guias (defecto #3): despachado si todas salieron, en proceso si alguna se recibio.
 * Regla de los dos tramos: la guia propia es la del vuelo (segundo tramo si existe) y la del primer tramo queda como origen.
 */
class ConciliaBookings
{
    /** Indice de recepciones de la referencia por "booking|AWB" para decidir si la guia esta recibida (completa o en fisica). */
    private array $recepciones = [];

    /** Recibe el contexto y el conciliador de vuelos (para el vuelo comodin de los bookings huerfanos). */
    public function __construct(private Contexto $ctx, private ConciliaVuelos $vuelos)
    {
    }

    /** Carga el estado de recepcion de cada booking+AWB (por cualquiera de sus dos AWB) desde la replica de recepciones. */
    private function cargarRecepciones(): void
    {
        foreach (DB::table('aereo_recepciones_firebase')->select('booking_id_origen', 'awb_normalized', 'awb_1st_leg', 'awb_2nd_leg', 'estado')->cursor() as $r) {
            foreach ([$r->awb_normalized, Normaliza::awb($r->awb_1st_leg), Normaliza::awb($r->awb_2nd_leg)] as $awb) {
                if ($awb && $r->booking_id_origen) {
                    $this->recepciones["{$r->booking_id_origen}|{$awb}"] = $r->estado;
                }
            }
        }
    }

    /** Estado de la guia: despachada si la linea (o el booking) lo dice; si no, segun su recepcion fisica. */
    private function estadoGuia(string $bookingOrigen, array $linea, ?string $awb, ?string $origen, bool $bookingDespachado): string
    {
        if ($bookingDespachado || ! empty($linea['dispatched'])) {
            return 'despachada';
        }
        $recepcion = $this->recepciones["{$bookingOrigen}|{$awb}"] ?? ($origen ? ($this->recepciones["{$bookingOrigen}|{$origen}"] ?? null) : null);

        return match ($recepcion) {
            'complete' => 'recibida', 'in_physical' => 'recibida_parcial', default => 'pendiente',
        };
    }

    /** Fila de `aereo_guias` para una linea del booking, o null si el AWB no es valido o ya esta en el booking (queda anotado). */
    private function filaGuia(string $bookingOrigen, array $linea, bool $despachado, array &$vistos): ?array
    {
        $segunda = Normaliza::awb($linea['awb_2nd_leg'] ?? null);
        $primera = Normaliza::awb($linea['awb_number'] ?? null);
        [$awb, $origen] = $segunda ? [$segunda, $primera] : [$primera, null];
        if ($awb === null) {
            $this->ctx->pendiente('guia', $bookingOrigen, 'awb_invalido', 'Linea con AWB ' . json_encode($linea['awb_number'] ?? null));

            return null;
        }
        if (isset($vistos[$awb])) {
            $this->ctx->pendiente('guia', "{$bookingOrigen}:{$awb}", 'awb_repetido_en_booking', 'La referencia repite el AWB en el mismo booking: se conserva la primera linea.');

            return null;
        }
        $vistos[$awb] = true;
        $bruto = max(0, (float) ($linea['weight'] ?? 0));
        $cobrable = max(0, (float) ($linea['chargeable_weight'] ?? 0));
        if ($bruto > 0 && $cobrable > $bruto * Guia::factorMaxCobrable()) {
            $this->ctx->pendiente('guia', "{$bookingOrigen}:{$awb}", 'cobrable_sospechoso', "Cobrable {$cobrable} kg vs bruto {$bruto} kg (defecto #6): queda sin aprobar, requiere revision.");
        }

        return [
            'awb_normalizado' => $awb, 'awb_origen_normalizado' => $origen, 'piezas_declaradas' => max(0, (int) ($linea['pieces'] ?? 0)),
            'peso_bruto_kg' => $bruto, 'peso_cobrable_kg' => $cobrable, 'peso_cobrable_aprobado' => 0,
            'tiene_mercancia_peligrosa' => (int) ! empty($linea['ddgg']), 'tiene_baterias_litio' => (int) ! empty($linea['battery']),
            'estado_id' => $this->ctx->estado('guia', $this->estadoGuia($bookingOrigen, $linea, $awb, $origen, $despachado)),
            'origen_id' => "{$bookingOrigen}:{$awb}",
        ] + $this->ctx->sello();
    }

    /** Estado derivado del booking a partir de los estados de sus guias (codigo de la guia ya resuelto en `estado_id`). */
    private function estadoBooking(array $guias, bool $despachado): string
    {
        $codigos = array_map(fn ($g) => DB::table('estados')->where('id', $g['estado_id'])->value('codigo'), $guias);
        if ($despachado || ($codigos && count(array_unique($codigos)) === 1 && $codigos[0] === 'despachada')) {
            return 'despachado';
        }

        return array_intersect($codigos, ['recibida', 'recibida_parcial', 'despachada']) ? 'en_proceso' : 'solicitado';
    }

    /** Recorre los bookings de la referencia: crea cada uno con su estado derivado y sus guias. */
    public function ejecutar(): void
    {
        $this->cargarRecepciones();
        $existentes = $this->ctx->mapaDe('aereo_bookings');
        $vuelos = $this->ctx->mapaDe('aereo_vuelos');
        $clientes = $this->ctx->mapaDe('clientes');
        $tipos = DB::table('aereo_tipos_booking')->pluck('id', 'codigo');
        $comodin = null;
        foreach (DB::table('aereo_bookings_firebase')->orderBy('id')->get() as $b) {
            if (isset($existentes[$b->id_origen])) {
                $this->ctx->contar('aereo_bookings', 'ya_existian');
                continue;
            }
            $vueloId = $vuelos[$b->vuelo_id_origen] ?? $this->ctx->aliasVuelos[$b->vuelo_id_origen] ?? null;
            if ($vueloId === null) {
                $this->ctx->pendiente('booking', $b->id_origen, 'booking_sin_vuelo', 'Su vuelo ya no existe en la referencia: cuelga del vuelo comodin SIN-VUELO.');
                $vueloId = $comodin ??= $this->vuelos->vueloSinVuelo();
            }
            $despachado = (bool) $b->despachado;
            $vistos = [];
            $guias = [];
            foreach (json_decode((string) $b->awb_lineas, true) ?: [] as $linea) {   // foreach (no array_map): `$vistos` se pasa por referencia
                if ($guia = $this->filaGuia($b->id_origen, $linea, $despachado, $vistos)) {
                    $guias[] = $guia;
                }
            }
            $id = DB::table('aereo_bookings')->insertGetId([
                'vuelo_id' => $vueloId, 'cliente_id' => $clientes[$b->cliente_id_origen ?? ''] ?? $this->clienteDe($b, $clientes),
                'tipo_booking_id' => $tipos[$b->booking_tipo] ?? $tipos['simple'], 'referencia' => $b->linea_numero ? substr($b->linea_numero, 0, 60) : null,
                'estado_id' => $this->ctx->estado('booking', $this->estadoBooking($guias, $despachado)), 'origen_id' => $b->id_origen,
                'created_at' => $b->creado_en ? Carbon::parse($b->creado_en) : now(), 'updated_at' => now(),
            ]);
            $this->ctx->contar('aereo_bookings', 'creadas');
            if ($guias) {
                $this->ctx->insertar('aereo_guias', array_map(fn ($g) => $g + ['booking_id' => $id], $guias));
            }
        }
    }

    /** Cliente del booking: la replica ya resolvio `cliente_id` hacia `clientes_firebase`; se traduce al cliente propio por su origen. */
    private function clienteDe(object $b, array $clientes): int
    {
        $origen = DB::table('clientes_firebase')->where('id', $b->cliente_id)->value('id_origen');

        return $clientes[$origen] ?? throw new \RuntimeException("Booking {$b->id_origen} sin cliente resoluble.");
    }
}
