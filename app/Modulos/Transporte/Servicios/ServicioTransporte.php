<?php

namespace App\Modulos\Transporte\Servicios;

use App\Modulos\Transporte\Modelos\ColaChofer;
use App\Modulos\Transporte\Modelos\Factura;
use App\Modulos\Transporte\Modelos\Llegada;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Support\Facades\DB;

/**
 * REGLAS DEL TRANSPORTE TERCERIZADO: cola de choferes (vence sola a las 3 horas), llegadas y facturas de proveedor.
 * Lo que la referencia hace y se replica: el aviso del chofer dura 3 h; una factura cuya suma de lineas no coincide con su total o
 * que repite numero y proveedor queda "a revisar"; anular siempre lleva motivo. No se inventa: la lectura de la factura por IA y el
 * calculo del costo estimado por tarifa quedan fuera hasta tener la regla confirmada.
 */
class ServicioTransporte
{
    /** Horas de vida del aviso de un chofer en la cola (regla de la referencia). */
    public const HORAS_COLA = 3;

    /** El chofer se anuncia: queda esperando y vence a las 3 horas. */
    public function anunciar(?int $proveedorId, ?string $chofer): ColaChofer
    {
        return ColaChofer::create(['proveedor_id' => $proveedorId, 'chofer_nombre' => $chofer ? mb_substr(trim($chofer), 0, 80) : null, 'anunciado_en' => now(),
            'vence_en' => now()->addHours(self::HORAS_COLA), 'estado_id' => Estado::idDe('trp_cola', 'esperando')]);
    }

    /** Pasa a "vencida" todo aviso esperando cuya hora de vencimiento ya paso (cada cambio queda en la auditoria). Devuelve cuantos. */
    public function vencerCola(): int
    {
        $vencidos = ColaChofer::whereHas('estado', fn ($e) => $e->where('codigo', 'esperando'))->where('vence_en', '<', now())->get();
        $vencidos->each->cambiarEstado('vencida');

        return $vencidos->count();
    }

    /** Ata un aviso vigente a una orden de entrega; uno vencido o ya vinculado no se puede usar. */
    public function vincular(ColaChofer $aviso, int $ordenEntregaId): void
    {
        if (! $aviso->estaEn('esperando') || $aviso->vence_en->isPast()) {
            throw new OperacionNoPermitida('El aviso del chofer ya venció o ya está vinculado.');
        }
        DB::transaction(function () use ($aviso, $ordenEntregaId) {
            $aviso->update(['orden_entrega_id' => $ordenEntregaId]);
            $aviso->cambiarEstado('vinculada');
        });
    }

    /** Registra una llegada de camion (manual desde pantalla o QR). */
    public function registrarLlegada(array $d, string $origen = 'manual'): Llegada
    {
        return Llegada::create(['dia' => $d['dia'] ?? now()->toDateString(), 'hora' => $d['hora'] ?? now()->format('H:i'), 'proveedor_id' => $d['proveedor_id'] ?? null, 'equipo' => $d['equipo'] ?? null,
            'origen' => $origen, 'distancia_m' => $d['distancia_m'] ?? null, 'atendida_en' => now(), 'estado_id' => Estado::idDe('trp_llegada', 'registrada')]);
    }

    /**
     * Carga una factura de proveedor con sus lineas. Queda "sin dudas" solo si la suma de lineas coincide con el total y no repite numero
     * y proveedor de otra factura vigente; si no, "a revisar" y la repetida apunta a la original.
     */
    public function cargarFactura(array $cab, array $lineas): Factura
    {
        $suma = round(collect($lineas)->sum('monto'), 2);
        $total = round((float) $cab['total'], 2);
        $original = ! empty($cab['numero']) ? Factura::where('numero', $cab['numero'])->where('proveedor_id', $cab['proveedor_id'] ?? null)
            ->whereHas('estado', fn ($e) => $e->where('codigo', '!=', 'anulada'))->orderBy('id')->first() : null;
        $dudas = ($suma !== $total ? 1 : 0) + ($original ? 1 : 0);

        return DB::transaction(function () use ($cab, $lineas, $suma, $total, $original, $dudas) {
            $f = Factura::create($cab + ['total' => $total, 'suma_lineas' => $suma, 'lineas_con_dudas' => $dudas, 'duplicada_de_id' => $original?->id,
                'estado_id' => Estado::idDe('trp_factura', $dudas ? 'a_revisar' : 'sin_dudas')]);
            foreach (array_values($lineas) as $i => $l) {
                $f->lineas()->create($l + ['n' => $i + 1, 'estado_id' => Estado::idDe('trp_factura_linea', 'vigente')]);
            }

            return $f;
        });
    }
}
