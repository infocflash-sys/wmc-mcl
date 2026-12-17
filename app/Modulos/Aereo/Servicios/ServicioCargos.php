<?php

namespace App\Modulos\Aereo\Servicios;

use App\Modulos\Aereo\Modelos\Cargo;
use App\Modulos\Aereo\Modelos\ClienteFacturacion;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TarifaCliente;
use App\Nucleo\Estados\Estado;
use Carbon\CarbonInterface;

/*
 * SERVICIO DE CARGOS (liquidacion previa). Replica el QUE de la produccion de MCL (contrastado con sus 5.813 cargos automaticos, ver
 * `php artisan cargos:validar`): al despachar una guia de un cliente con cargos automaticos se emite un conjunto de lineas que depende de
 *  - el TIPO DE CARGA de la guia (LOOSE suelta / BUP armada): cada concepto aplica a uno o a ambos;
 *  - la REGLA DE CANTIDAD del concepto: kilo cobrable, uno por guia, pallets segun piezas (1 cada 16) o segun peso (cobrable / kg por pallet del cliente);
 *  - los GRUPOS: varios conceptos con el mismo `agrupa_en` suman en una sola linea impresa (BUILD UP + K9 + DROP OFF); si el cliente tiene un
 *    concepto de mayor precedencia habilitado (all-in) ese gana solo, sin sumar;
 *  - la AEROLINEA y la VIGENCIA: se usa la tarifa que rige a la fecha de despacho y la especifica de la aerolinea gana a la general.
 * Conceptos con regla_cantidad vacia mantienen el comportamiento original por unidad (por_kg / por_awb); `ninguna` = nunca se emite solo.
 * La linea se calcula en `lineasPara` (sin guardar nada, la usa la validacion) y se graba en `generarPara`. El flete (`airfreight`) queda fuera.
 */
class ServicioCargos
{
    /** Conceptos que nunca generan cargo automatico. */
    private const EXCLUIDOS = ['airfreight'];

    /** Piezas por pallet de madera cuando se cobra por piezas (observado en la produccion, 100 % en Express Line). */
    private const PIEZAS_POR_PALLET = 16;

    /** Calcula las lineas de cargo que corresponden a la guia a la `$fecha` (por defecto ahora), sin guardar nada. */
    public static function lineasPara(Guia $guia, ?CarbonInterface $fecha = null): array
    {
        $booking = $guia->booking;
        $fact = ClienteFacturacion::where('cliente_id', $booking->cliente_id)->first();
        $flete = ServicioFlete::lineaPara($guia);                     // el flete no depende de los cargos automaticos del cliente
        if (! $fact || ! $fact->cargos_automaticos) {
            return $flete ? [$flete] : [];
        }
        $fecha ??= now();
        $tipo = $guia->tipoCargaEfectivo();                   // null = no se sabe: los conceptos que dependen del tipo no se emiten (no se supone nada)
        $peso = (float) ($fact->base_peso === 'bruto' ? $guia->peso_bruto_kg : ($guia->peso_cobrable_kg ?: $guia->peso_bruto_kg));
        $aerolinea = $booking->vuelo->aerolinea_id;

        $candidatas = [];
        foreach (TarifaCliente::where('cliente_id', $booking->cliente_id)->distinct()->pluck('concepto_id') as $conceptoId) {
            $tarifa = ServicioTarifario::vigente($booking->cliente_id, $conceptoId, $aerolinea, $fecha);
            if (! $tarifa || ! $tarifa->habilitada) {
                continue;
            }
            $concepto = $tarifa->concepto;
            if (in_array($concepto->codigo, self::EXCLUIDOS, true) || $concepto->regla_cantidad === 'ninguna' || ($concepto->aplica_a && $concepto->aplica_a !== $tipo)) {
                continue;
            }
            if (self::fueraPorHibridoAv($concepto, $fact, $booking->vuelo)) {
                continue;
            }
            if ($concepto->codigo === 'wooden_pallet' && $fact->madera_aplica_a && $fact->madera_aplica_a !== $tipo) {
                continue;
            }
            $candidatas[] = [$concepto, $tarifa];
        }

        $lineas = $flete ? [$flete] : [];
        foreach (self::agrupar($candidatas) as $grupo) {
            $linea = self::armarLinea($grupo, $guia, $fact, $peso);
            $linea && $lineas[] = $linea + ['cliente_id' => $booking->cliente_id, 'base_peso' => $fact->base_peso];
        }

        return $lineas;
    }

    /** Clientes hibridos AV: la carga de Avianca la maneja el modulo AV. `bloquea` = no se emite alli; `solo` = se emite unicamente alli. */
    private static function fueraPorHibridoAv($concepto, ClienteFacturacion $fact, $vuelo): bool
    {
        if (! $concepto->en_av) {
            return false;
        }
        $esAv = $fact->hibrido_av && stripos((string) ($vuelo->aerolinea->nombre ?? ""), "avianca") !== false;

        return $concepto->en_av === "bloquea" ? $esAv : ! $esAv;
    }

    /** Junta los conceptos que comparten `agrupa_en` (ganando la mayor precedencia si hay all-in) y deja los demas como grupos de uno. */
    private static function agrupar(array $candidatas): array
    {
        $grupos = [];
        foreach ($candidatas as [$concepto, $tarifa]) {
            $clave = $concepto->agrupa_en ?: 'solo:' . $concepto->id;
            $grupos[$clave][] = [$concepto, $tarifa];
        }
        foreach ($grupos as $clave => $miembros) {
            $max = max(array_map(fn ($m) => $m[0]->precedencia, $miembros));
            $grupos[$clave] = $max > 0 ? array_values(array_filter($miembros, fn ($m) => $m[0]->precedencia === $max)) : $miembros;
        }

        return array_values($grupos);
    }

    /** Arma una linea (concepto principal, cantidad, precio compuesto y monto con minimo); null si no corresponde emitirla. */
    private static function armarLinea(array $grupo, Guia $guia, ClienteFacturacion $fact, float $peso): ?array
    {
        [$concepto, $tarifa] = $grupo[0];
        $porKg = $concepto->codigo === 'wooden_pallet' && $fact->madera_por_kg;
        $cantidad = self::cantidad($porKg ? 'peso_cobrable' : $concepto->regla_cantidad, $concepto->unidad, $guia, $fact, $peso);
        if ($cantidad === null) {
            return null;
        }
        $precio = round(array_sum(array_map(fn ($m) => (float) $m[1]->tarifa, $grupo)), 4);
        if (($precio == 0.0 && ! $concepto->emite_en_cero) || $cantidad <= 0) {
            return null;                                                 // tarifa en cero: la referencia no emite la linea (salvo la marca "no manejado")
        }
        $minimo = $tarifa->cargo_minimo ?? $concepto->cargo_minimo;
        $bruto = round($cantidad * $precio, 2);
        $usaMinimo = $minimo !== null && (float) $minimo > 0 && $bruto < (float) $minimo;

        return [
            'concepto_id' => $concepto->id, 'tarifa_cliente_id' => $tarifa->id, 'nombre_cargo' => $concepto->nombre_en_cargo ?: $concepto->nombre,
            'componentes' => count($grupo) > 1 ? implode('+', array_map(fn ($m) => rtrim(rtrim(number_format((float) $m[1]->tarifa, 4, '.', ''), '0'), '.'), $grupo)) : null,
            'unidad' => $porKg ? 'por_kg' : $concepto->unidad, 'cantidad' => $cantidad, 'tarifa' => $precio, 'moneda' => $tarifa->moneda,
            'minimo_aplicado' => $usaMinimo ? $minimo : null, 'monto' => $usaMinimo ? (float) $minimo : $bruto,
        ];
    }

    /** Cantidad a cobrar segun la regla del concepto (o, si no tiene, segun su unidad); null si no se calcula sola. */
    private static function cantidad(?string $regla, string $unidad, Guia $guia, ClienteFacturacion $fact, float $peso): ?float
    {
        $regla ??= match ($unidad) { 'por_kg' => 'peso_cobrable', 'por_awb' => 'uno_por_guia', default => null };

        return match ($regla) {
            'peso_cobrable' => $peso,
            'uno_por_guia' => 1.0,
            'pallets_piezas' => (float) max(1, (int) round(((int) $guia->piezas_declaradas) / self::PIEZAS_POR_PALLET)),
            'pallets_peso' => $fact->kg_por_pallet ? (float) max(1, (int) round($peso / (float) $fact->kg_por_pallet)) : null,
            default => null,
        };
    }

    /** Genera (graba) los cargos de la guia despachada; devuelve los creados (los ya existentes no se duplican). */
    public static function generarPara(Guia $guia, string $origen = "auto"): array
    {
        $booking = $guia->booking;
        $fecha = now();
        $creados = [];
        foreach (self::lineasPara($guia, $fecha) as $l) {
            if (Cargo::where(['guia_id' => $guia->id, 'concepto_id' => $l['concepto_id'], 'es_activo' => 1])->exists()) {
                continue;
            }
            $creados[] = Cargo::create($l + [
                "origen" => $origen, "booking_id" => $booking->id, 'guia_id' => $guia->id, 'vuelo_id' => $booking->vuelo_id, 'peso_bruto_kg' => $guia->peso_bruto_kg,
                'peso_cobrable_kg' => $guia->peso_cobrable_kg, 'despachado_en' => $fecha, 'es_activo' => 1, 'estado_id' => Estado::idDe('cargo', 'pendiente'),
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
