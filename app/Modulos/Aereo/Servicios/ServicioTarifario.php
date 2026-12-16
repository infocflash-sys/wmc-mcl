<?php

namespace App\Modulos\Aereo\Servicios;

use App\Modulos\Aereo\Modelos\TarifaCliente;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/*
 * SERVICIO DEL TARIFARIO: dos operaciones. (1) `cambiar`: pone un precio nuevo a un cliente creando una version con vigencia y
 * cerrando la anterior (nunca se edita un precio en el lugar, asi el historial explica cualquier cargo viejo). (2) `vigente`: busca el
 * precio que corresponde a un cliente + concepto + aerolinea en una fecha; la tarifa especifica de aerolinea gana a la general.
 */
class ServicioTarifario
{
    /** Pone la tarifa `$tarifa` desde `$desde`; devuelve la version nueva, o la actual si no cambia nada. */
    public static function cambiar(int $clienteId, int $conceptoId, ?int $aerolineaId, float $tarifa, ?float $minimo, bool $habilitada, CarbonInterface $desde, ?string $aerolineaTexto = null): TarifaCliente
    {
        return DB::transaction(function () use ($clienteId, $conceptoId, $aerolineaId, $tarifa, $minimo, $habilitada, $desde, $aerolineaTexto) {
            $actual = TarifaCliente::where(['cliente_id' => $clienteId, 'concepto_id' => $conceptoId, 'es_vigente' => 1])
                ->where(fn ($q) => $aerolineaId ? $q->where('aerolinea_id', $aerolineaId) : $q->whereNull('aerolinea_id'))->lockForUpdate()->first();
            if ($actual) {
                if ((float) $actual->tarifa === $tarifa && (float) ($actual->cargo_minimo ?? 0) === (float) ($minimo ?? 0) && $actual->habilitada === $habilitada) {
                    return $actual;                                      // sin cambios: no se crea una version igual
                }
                if ($desde->lte($actual->vigente_desde)) {
                    throw new OperacionNoPermitida('La nueva vigencia debe empezar después de la actual (' . $actual->vigente_desde->format('d/m/Y') . ').');
                }
                $actual->reemplazar($desde);
            }
            $nueva = new TarifaCliente([
                'cliente_id' => $clienteId, 'concepto_id' => $conceptoId, 'aerolinea_id' => $aerolineaId, 'aerolinea_texto' => $aerolineaTexto, 'tarifa' => $tarifa,
                'cargo_minimo' => $minimo, 'habilitada' => $habilitada, 'vigente_desde' => $desde->toDateString(), 'es_vigente' => 1,
            ]);
            $nueva->moneda = 'USD';
            $nueva->estado_id = Estado::idDe('tarifa_cliente', 'vigente');
            $nueva->save();

            return $nueva;
        });
    }

    /** Tarifa que rige en `$fecha` para el cliente, concepto y aerolinea (la de la aerolinea gana a la general); null si no hay. */
    public static function vigente(int $clienteId, int $conceptoId, ?int $aerolineaId, CarbonInterface $fecha): ?TarifaCliente
    {
        $consulta = fn ($aerolinea) => TarifaCliente::where(['cliente_id' => $clienteId, 'concepto_id' => $conceptoId])
            ->where('vigente_desde', '<=', $fecha->toDateString())->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', $fecha->toDateString()))
            ->where(fn ($q) => $aerolinea ? $q->where('aerolinea_id', $aerolinea) : $q->whereNull('aerolinea_id'))->orderByDesc('vigente_desde')->first();

        return ($aerolineaId ? $consulta($aerolineaId) : null) ?? $consulta(null);
    }
}
