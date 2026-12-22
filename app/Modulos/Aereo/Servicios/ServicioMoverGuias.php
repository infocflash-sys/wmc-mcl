<?php

namespace App\Modulos\Aereo\Servicios;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Uld;
use App\Modulos\Aereo\Modelos\UldGuia;
use App\Modulos\Aereo\Modelos\Vuelo;
use App\Nucleo\Auditoria\ServicioAuditoria;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Facades\DB;

/**
 * MOVER GUIAS A OTRO VUELO (lo que en MCL hace el agente `reassignWarehouseData`: cuando un cliente cambia guias de vuelo, el servidor
 * mueve los datos de bodega que el cliente no puede escribir). Reglas que se conservan de la referencia:
 *   - maximo 200 guias por vez y todas del mismo cliente (el cliente solo mueve lo suyo);
 *   - las recepciones y sus bultos viajan con la guia (aqui cuelgan de la guia, no llevan un vuelo propio: no hay nada que copiar);
 *   - una ULD cambia de vuelo SOLO si todas sus guias activas se mudan; si solo se muda una parte, esas guias se sacan de la ULD
 *     (la ULD no puede quedar con guias de dos vuelos);
 *   - queda un registro de auditoria con el motivo.
 * Reglas propias, para no cobrar mal: no se mueve una guia despachada o cancelada (sus cargos ya se generaron) ni una guia de una ULD CERRADA
 * si la ULD se queda con las demas (hay que reabrirla). El booking de destino se busca o se crea con el mismo cliente, tipo y referencia.
 */
class ServicioMoverGuias
{
    public const MAXIMO = 200;

    /** Mueve las guias al vuelo destino y devuelve cuantas se movieron, que ULD cambiaron de vuelo y de cuales se sacaron guias. */
    public function mover(array $guiaIds, Vuelo $destino, string $motivo): array
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new OperacionNoPermitida('Indique el motivo del cambio de vuelo.');
        }
        if (count($guiaIds) === 0 || count($guiaIds) > self::MAXIMO) {
            throw new OperacionNoPermitida('Se pueden mover de 1 a ' . self::MAXIMO . ' guías por vez.');
        }
        if (! $destino->admiteBookings()) {
            throw new OperacionNoPermitida('El vuelo de destino no admite bookings.');
        }
        $guias = Guia::withoutGlobalScopes()->with('booking')->whereIn('id', $guiaIds)->get();
        $this->validar($guias, $guiaIds, $destino);

        return DB::transaction(function () use ($guias, $destino, $motivo) {
            $resumen = ['movidas' => 0, 'ulds_movidas' => [], 'ulds_con_guias_quitadas' => []];
            $this->moverUlds($guias, $destino, $motivo, $resumen);
            foreach ($guias as $guia) {
                $origen = $guia->booking;
                $guia->booking_id = $this->bookingDestino($origen, $destino)->id;
                $guia->save();
                ServicioAuditoria::registrar('mover_vuelo', 'aereo_guias', $guia->id, ['vuelo_id' => $origen->vuelo_id], ['vuelo_id' => $destino->id], $motivo);
                $resumen['movidas']++;
            }

            return $resumen;
        });
    }

    /** Controla las reglas de la operacion antes de tocar nada (todo o nada). */
    private function validar($guias, array $ids, Vuelo $destino): void
    {
        if ($guias->count() !== count(array_unique($ids))) {
            throw new OperacionNoPermitida('Alguna guía no existe.');
        }
        if ($guias->pluck('booking.cliente_id')->unique()->count() > 1) {
            throw new OperacionNoPermitida('Las guías deben ser de un mismo cliente.');
        }
        foreach ($guias as $g) {
            if ($g->estaEn('despachada') || $g->estaEn('cancelada')) {
                throw new OperacionNoPermitida("La guía {$g->awb_normalizado} está {$g->estado->nombre}: no se puede mover (sus cargos ya se generaron).");
            }
            if ((int) $g->booking->vuelo_id === (int) $destino->id) {
                throw new OperacionNoPermitida("La guía {$g->awb_normalizado} ya está en ese vuelo.");
            }
        }
    }

    /** Booking del mismo cliente, tipo y referencia en el vuelo destino (lo crea si no existe). */
    private function bookingDestino(Booking $origen, Vuelo $destino): Booking
    {
        return Booking::withoutGlobalScopes()->firstOrCreate(
            ['vuelo_id' => $destino->id, 'cliente_id' => $origen->cliente_id, 'tipo_booking_id' => $origen->tipo_booking_id, 'referencia' => $origen->referencia],
            ['estado_id' => Estado::idDe('booking', 'solicitado')],
        );
    }

    /** Resuelve las ULD de las guias: las que se mudan enteras cambian de vuelo; en las demas se sacan las guias que se van. */
    private function moverUlds($guias, Vuelo $destino, string $motivo, array &$resumen): void
    {
        $idsMovidas = $guias->pluck('id')->all();
        $cargas = UldGuia::whereIn('guia_id', $idsMovidas)->where('es_activa', 1)->get()->groupBy('uld_id');
        foreach ($cargas as $uldId => $propias) {
            $uld = Uld::findOrFail($uldId);
            $activas = $uld->cargas()->pluck('guia_id')->all();
            if (! array_diff($activas, $idsMovidas)) {
                $uld->vuelo_id = $destino->id;
                $uld->save();
                $resumen['ulds_movidas'][] = $uld->numero;

                continue;
            }
            if (! $uld->estaEn('abierta')) {
                throw new OperacionNoPermitida("La ULD {$uld->numero} está cerrada y se queda con otras guías: reábrala para sacar las que se van.");
            }
            foreach ($propias as $carga) {
                $uld->quitar($carga, 'Cambio de vuelo de la guía: ' . $motivo);
            }
            $resumen['ulds_con_guias_quitadas'][] = $uld->numero;
        }
    }
}
