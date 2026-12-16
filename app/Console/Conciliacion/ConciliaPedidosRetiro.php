<?php

namespace App\Console\Conciliacion;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * CONCILIACION DE PEDIDOS DE RETIRO: pasa los pedidos de retiro que los clientes cargaron dentro de cada booking de la referencia
 * (campos `retiro_pedido_*`) a `aereo_pedidos_retiro`. Solo se toman los bookings con fecha de creacion del pedido. Los documentos
 * adjuntos viven en Firebase Storage y no se descargan aqui. Estado: procesado si la referencia lo marca, si no solicitado.
 */
class ConciliaPedidosRetiro
{
    /** Recibe el contexto de la corrida. */
    public function __construct(private Contexto $ctx)
    {
    }

    /** Fecha (solo dia) o null. */
    private function dia(?string $v): ?string
    {
        return $v ? Carbon::parse($v)->toDateString() : null;
    }

    /** Crea los pedidos que faltan, uno por booking (clave de origen = id del booking de la referencia). */
    public function ejecutar(): void
    {
        $existentes = $this->ctx->mapaDe('aereo_pedidos_retiro');
        $bookings = $this->ctx->mapaDe('aereo_bookings');
        $filas = [];
        foreach (DB::table('aereo_bookings_firebase')->whereNotNull('retiro_pedido_creado_en')->orderBy('id')->get() as $b) {
            if (isset($existentes[$b->id_origen])) {
                $this->ctx->contar('aereo_pedidos_retiro', 'ya_existian');
                continue;
            }
            $bookingId = $bookings[$b->id_origen] ?? null;
            if ($bookingId === null) {
                $this->ctx->pendiente('pedido_retiro', $b->id_origen, 'pedido_sin_booking', 'El booking del pedido no se concilio.');
                continue;
            }
            $procesado = (bool) $b->retiro_pedido_processed;
            $filas[] = [
                'booking_id' => $bookingId, 'aerolinea_texto' => $b->retiro_pedido_aerolinea ? substr($b->retiro_pedido_aerolinea, 0, 80) : null,
                'ubicacion_retiro' => $b->retiro_pedido_desde ? substr($b->retiro_pedido_desde, 0, 160) : ($b->retiro_desde ? substr($b->retiro_desde, 0, 160) : null),
                'contacto' => $b->retiro_pedido_contacto ?: null, 'telefono' => $b->retiro_pedido_telefono ?: null,
                'listo_desde' => $this->dia($b->retiro_pedido_ready_fecha), 'ultimo_dia_libre' => $this->dia($b->retiro_pedido_ldf), 'notas' => $b->retiro_pedido_notas ?: null,
                'estado_id' => $this->ctx->estado('pedido_retiro', $procesado ? 'procesado' : 'solicitado'), 'origen_id' => $b->id_origen,
                'created_at' => Normaliza::fechaUtc($b->retiro_pedido_creado_en) ?? now(), 'updated_at' => now(),
            ];
        }
        $this->ctx->insertar('aereo_pedidos_retiro', $filas, 200);
    }
}
