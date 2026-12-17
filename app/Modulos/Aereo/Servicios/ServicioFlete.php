<?php

namespace App\Modulos\Aereo\Servicios;

use App\Modulos\Aereo\Modelos\FleteTarifa;
use App\Modulos\Aereo\Modelos\FleteTarifaCliente;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use Illuminate\Support\Facades\DB;

/*
 * FLETE AEREO ("Airfreight"). Replica lo observado en la produccion de MCL (14 de 15 desgloses exactos, el otro lleva un ajuste manual):
 *  - Solo se emite si el cliente tiene tarifa de flete propia para la ruta del vuelo (aerolinea + destino + tipo de aeronave).
 *  - kg_regular = min(cobrable, pivote total) y kg_premio = lo que excede el pivote; el pivote es la suma de los pivotes de los ULD de la guia
 *    (segun la aerolinea). Sin premium o sin ULD con pivote, todos los kg van a la tarifa regular.
 *  - total = kg_regular x tarifa + kg_premio x premium, con el minimo por AWB si lo hay.
 * NO CONFIRMADO en los datos: que pasa con un ULD compartido entre guias (el desglose de la referencia trae `compartido`, siempre falso en
 * los casos vistos); aqui el pivote se toma completo.
 */
class ServicioFlete
{
    /** Linea de flete de la guia o null si el cliente no tiene tarifa de flete para esa ruta. */
    public static function lineaPara(Guia $guia): ?array
    {
        $booking = $guia->booking;
        $vuelo = $booking->vuelo;
        $propia = self::tarifaDelCliente($booking->cliente_id, (string) ($vuelo->aerolinea->nombre ?? ''), (int) $vuelo->destino_aeropuerto_id, (string) $vuelo->tipo_aeronave);
        $concepto = TarifaConcepto::where('codigo', 'airfreight')->first();
        $cw = (float) ($guia->peso_cobrable_kg ?: $guia->peso_bruto_kg);
        if (! $propia || ! $concepto || $cw <= 0) {
            return null;
        }
        $pivote = self::pivoteDeUlds($guia, (string) ($vuelo->aerolinea->nombre ?? ''));
        $premium = $propia->premium_kg !== null ? (float) $propia->premium_kg : null;
        $kgRegular = ($premium !== null && $pivote > 0) ? min($cw, $pivote) : $cw;
        $kgPremio = $cw - $kgRegular;
        $monto = round($kgRegular * (float) $propia->tarifa_kg + $kgPremio * (float) $premium, 2);
        $minimo = (float) $propia->minimo_awb;
        $usaMinimo = $minimo > 0 && $monto < $minimo;
        $monto = $usaMinimo ? $minimo : $monto;

        return [
            'concepto_id' => $concepto->id, 'tarifa_cliente_id' => null, 'nombre_cargo' => 'Airfreight', 'componentes' => $kgPremio > 0 ? "{$kgRegular}x{$propia->tarifa_kg}+{$kgPremio}x{$premium}" : null,
            'unidad' => 'por_kg', 'cantidad' => $cw, 'tarifa' => round($monto / $cw, 4), 'moneda' => 'USD', 'minimo_aplicado' => $usaMinimo ? $minimo : null, 'monto' => $monto,
            'cliente_id' => $booking->cliente_id, 'base_peso' => 'cobrable',
        ];
    }

    /** Tarifa propia activa del cliente para la ruta (se compara la aerolinea por nombre, sin distinguir mayusculas). */
    private static function tarifaDelCliente(int $clienteId, string $aerolinea, int $destinoId, string $tipoAeronave): ?FleteTarifaCliente
    {
        return FleteTarifaCliente::where('cliente_id', $clienteId)->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'))
            ->whereHas('tarifa', fn ($t) => $t->where(['destino_aeropuerto_id' => $destinoId, 'tipo_aeronave' => $tipoAeronave])
                ->whereRaw('? like concat("%", lower(aerolinea_texto), "%")', [mb_strtolower($aerolinea)]))->with('tarifa')->first();
    }

    /** Suma de los pivotes de los ULD en los que viaja la guia, segun la aerolinea (LATAM o Avianca); 0 si no hay ULD o no tienen pivote. */
    private static function pivoteDeUlds(Guia $guia, string $aerolinea): int
    {
        $col = stripos($aerolinea, 'avianca') !== false ? 'pivote_avianca_kg' : 'pivote_latam_kg';

        return (int) DB::table('aereo_uld_guias as ug')->join('aereo_ulds as u', 'u.id', '=', 'ug.uld_id')->join('aereo_uld_tipos as t', 't.id', '=', 'u.uld_tipo_id')
            ->where('ug.guia_id', $guia->id)->where('ug.es_activa', 1)->sum("t.{$col}");
    }
}
