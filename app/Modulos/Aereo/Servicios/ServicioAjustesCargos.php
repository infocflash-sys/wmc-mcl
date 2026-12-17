<?php

namespace App\Modulos\Aereo\Servicios;

use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;

/*
 * AJUSTES SOBRE CARGOS, como los hace la produccion de MCL: (1) ajustar a mano la tarifa de un cargo conservando la original y el motivo,
 * (2) exonerar el minimo con motivo, (3) agregar un cargo manual (por guia o solo por vuelo/referencia) y (4) recuperar los cargos de una
 * guia despachada a la que le faltaban. Solo se tocan cargos PENDIENTES: uno facturado o descartado no se modifica. Todo con motivo.
 */
class ServicioAjustesCargos
{
    /** Cambia la tarifa de un cargo pendiente; el monto se recalcula (con el minimo del concepto salvo que este exonerado). */
    public static function ajustarTarifa(Cargo $cargo, float $tarifa, string $motivo): void
    {
        self::exigirPendiente($cargo);
        $cargo->forceFill(['tarifa_original' => $cargo->tarifa_original ?? $cargo->tarifa, 'tarifa' => $tarifa, 'ajuste_motivo' => mb_substr($motivo, 0, 255), 'ajustado_en' => now()]);
        $bruto = round((float) $cargo->cantidad * $tarifa, 2);
        $minimo = $cargo->minimo_exonerado ? null : ($cargo->minimo_aplicado ?? $cargo->concepto->cargo_minimo);
        $usaMinimo = $minimo !== null && (float) $minimo > 0 && $bruto < (float) $minimo;
        $cargo->forceFill(['minimo_aplicado' => $usaMinimo ? $minimo : null, 'monto' => $usaMinimo ? (float) $minimo : $bruto])->save();
    }

    /** Quita el minimo a un cargo pendiente que lo tenia aplicado: el monto pasa a ser cantidad x tarifa. */
    public static function exonerarMinimo(Cargo $cargo, string $motivo): void
    {
        self::exigirPendiente($cargo);
        if ($cargo->minimo_aplicado === null) {
            throw new OperacionNoPermitida('Este cargo no tiene mínimo aplicado.');
        }
        $cargo->forceFill(['minimo_exonerado' => true, 'minimo_exonerado_motivo' => mb_substr($motivo, 0, 255), 'minimo_aplicado' => null, 'monto' => round((float) $cargo->cantidad * (float) $cargo->tarifa, 2)])->save();
    }

    /** Agrega un cargo manual: con guia (toma su booking y vuelo) o solo con vuelo / referencia libre. */
    public static function crearManual(array $d): Cargo
    {
        $concepto = TarifaConcepto::findOrFail($d['concepto_id']);
        $guia = ! empty($d['guia_id']) ? Guia::withoutGlobalScopes()->with('booking')->findOrFail($d['guia_id']) : null;
        if ($guia && Cargo::where(['guia_id' => $guia->id, 'concepto_id' => $concepto->id, 'es_activo' => 1])->exists()) {
            throw new OperacionNoPermitida('La guía ya tiene un cargo activo de ese concepto.');
        }
        $monto = round((float) $d['cantidad'] * (float) $d['tarifa'], 2);

        return Cargo::create([
            'cliente_id' => $guia?->booking->cliente_id ?? $d['cliente_id'], 'origen' => 'manual', 'booking_id' => $guia?->booking_id, 'guia_id' => $guia?->id, 'vuelo_id' => $guia?->booking->vuelo_id ?? ($d['vuelo_id'] ?? null),
            'referencia' => $d['referencia'] ?? null, 'concepto_id' => $concepto->id, 'nombre_cargo' => $d['nombre_cargo'] ?? ($concepto->nombre_en_cargo ?: $concepto->nombre), 'unidad' => $concepto->unidad,
            'cantidad' => $d['cantidad'], 'tarifa' => $d['tarifa'], 'monto' => $monto, 'moneda' => 'USD', 'despachado_en' => now(), 'es_activo' => $guia ? 1 : null, 'estado_id' => Estado::idDe('cargo', 'pendiente'),
        ]);
    }

    /** Genera los cargos que le faltan a una guia ya despachada (marcados como recuperados); devuelve cuantos creo. */
    public static function recuperar(Guia $guia): int
    {
        if (! $guia->estaEn('despachada')) {
            throw new OperacionNoPermitida('Solo se recuperan cargos de una guía despachada.');
        }
        $creados = ServicioCargos::generarPara($guia, 'recuperado');

        return count($creados);
    }

    /** Un cargo facturado o descartado no se toca. */
    private static function exigirPendiente(Cargo $cargo): void
    {
        if (! $cargo->estaEn('pendiente')) {
            throw new OperacionNoPermitida('Solo se puede modificar un cargo pendiente.');
        }
    }
}
