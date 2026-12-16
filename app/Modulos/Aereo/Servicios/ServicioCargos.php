<?php

namespace App\Modulos\Aereo\Servicios;

use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\ClienteFacturacion;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TarifaCliente;
use App\Nucleo\Estados\Estado;

/*
 * SERVICIO DE CARGOS (liquidacion previa). Al despachar una guia de un cliente con cargos automaticos se genera un cargo por cada
 * tarifa vigente habilitada cuya unidad se calcula sola. SUPUESTOS (a confirmar con el usuario):
 *  - por_kg -> cantidad = peso segun `base_peso` del cliente (cobrable; si falta, bruto); por_awb -> 1.
 *  - Las unidades por_pallet / por_uld / por_hora / por_caja / plano / por_unidad_excedida NO se calculan solas (la guia no trae esa
 *    cantidad): se cargan a mano mas adelante. `airfreight` queda fuera (el flete lo factura la aerolinea).
 *  - monto = max(cantidad x tarifa, minimo); el minimo de la tarifa del cliente pisa al del concepto.
 *  - La vigencia se evalua a la fecha de despacho, asi un cambio de precio posterior no altera cargos ya generados.
 */
class ServicioCargos
{
    /** Unidades que se calculan automaticamente desde los datos de la guia. */
    private const AUTOMATICAS = ['por_kg', 'por_awb'];

    /** Conceptos que nunca generan cargo automatico. */
    private const EXCLUIDOS = ['airfreight'];

    /** Genera los cargos de la guia despachada; devuelve los creados (los ya existentes no se duplican). */
    public static function generarPara(Guia $guia): array
    {
        $booking = $guia->booking;
        $fact = ClienteFacturacion::where('cliente_id', $booking->cliente_id)->first();
        if (! $fact || ! $fact->cargos_automaticos) {
            return [];
        }
        $fecha = now();
        $peso = $fact->base_peso === 'bruto' ? $guia->peso_bruto_kg : ($guia->peso_cobrable_kg ?: $guia->peso_bruto_kg);
        $creados = [];
        $tarifas = TarifaCliente::where(['cliente_id' => $booking->cliente_id, 'habilitada' => true, 'es_vigente' => 1])->with('concepto')->get();
        foreach ($tarifas as $tarifa) {
            $concepto = $tarifa->concepto;
            if (in_array($concepto->codigo, self::EXCLUIDOS, true) || ! in_array($concepto->unidad, self::AUTOMATICAS, true)) {
                continue;
            }
            if ($tarifa->aerolinea_id && $tarifa->aerolinea_id !== $booking->vuelo->aerolinea_id) {
                continue;                                                // tarifa propia de otra aerolinea
            }
            if (Cargo::where(['guia_id' => $guia->id, 'concepto_id' => $concepto->id, 'es_activo' => 1])->exists()) {
                continue;
            }
            $cantidad = $concepto->unidad === 'por_awb' ? 1 : (float) $peso;
            $minimo = $tarifa->cargo_minimo ?? $concepto->cargo_minimo;
            $bruto = round($cantidad * (float) $tarifa->tarifa, 2);
            $usaMinimo = $minimo !== null && $bruto < (float) $minimo;
            $creados[] = Cargo::create([
                'cliente_id' => $booking->cliente_id, 'booking_id' => $booking->id, 'guia_id' => $guia->id, 'vuelo_id' => $booking->vuelo_id,
                'concepto_id' => $concepto->id, 'tarifa_cliente_id' => $tarifa->id, 'unidad' => $concepto->unidad, 'cantidad' => $cantidad,
                'tarifa' => $tarifa->tarifa, 'minimo_aplicado' => $usaMinimo ? $minimo : null, 'monto' => $usaMinimo ? (float) $minimo : $bruto,
                'moneda' => $tarifa->moneda, 'peso_bruto_kg' => $guia->peso_bruto_kg, 'peso_cobrable_kg' => $guia->peso_cobrable_kg, 'base_peso' => $fact->base_peso,
                'despachado_en' => $fecha, 'es_activo' => 1, 'estado_id' => Estado::idDe('cargo', 'pendiente'),
            ]);
        }

        return $creados;
    }

    /** Descarta (con motivo) los cargos PENDIENTES de la guia, p. ej. al deshacer el despacho. Los facturados no se tocan. */
    public static function descartarPendientes(Guia $guia, string $motivo): int
    {
        $n = 0;
        foreach (Cargo::where(['guia_id' => $guia->id, 'es_activo' => 1])->get() as $cargo) {
            if ($cargo->estaEn('pendiente')) {
                $cargo->motivo_descarte = mb_substr($motivo, 0, 255);
                $cargo->es_activo = null;
                $cargo->cambiarEstado('descartado', $motivo);
                $n++;
            }
        }

        return $n;
    }
}
