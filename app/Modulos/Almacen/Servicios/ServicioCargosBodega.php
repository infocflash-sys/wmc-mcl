<?php

namespace App\Modulos\Almacen\Servicios;

use App\Modulos\Almacen\Modelos\ServicioOrden;
use App\Modulos\Almacen\Modelos\SrvCargo;
use App\Modulos\Almacen\Modelos\SrvTarifa;
use App\Modulos\Almacen\Modelos\SrvTarifaCliente;
use App\Nucleo\Estados\Estado;

/**
 * CARGOS DE SERVICIOS DE BODEGA. Regla de la referencia: monto = cantidad x precio, pero nunca menos que el MINIMO del servicio
 * (ej. "200 kg x $0.04 (min $120)" -> 120). El precio y el minimo propios del cliente (excepcion) tienen prioridad sobre los de lista.
 * Verificado con sus 144 cargos de tarifario: 79 % coinciden con esta regla; el resto trae ajustes que NO se pudieron explicar con los datos
 * (recargo por parada extra del transporte, minimos distintos por cliente, cantidades redondeadas a mano): no se inventan, se cargan como
 * cargo manual con su detalle. Dias libres / ciclo del almacenaje tampoco se calculan solos (sin confirmar).
 */
class ServicioCargosBodega
{
    /** Precio y minimo vigentes de un concepto para un cliente: [precio, minimo|null]. */
    public function condiciones(int $clienteId, SrvTarifa $t): array
    {
        $x = SrvTarifaCliente::withoutGlobalScopes()->where('cliente_id', $clienteId)->where('tarifa_id', $t->id)->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'))->first();

        return [(float) ($x?->precio ?? $t->precio), $x?->minimo_cargo !== null ? (float) $x->minimo_cargo : ($t->minimo_cargo !== null ? (float) $t->minimo_cargo : null)];
    }

    /** Monto y texto de detalle de un cargo de tarifario: aplica el minimo y lo deja escrito, como la referencia. */
    public function calcular(float $cantidad, float $precio, ?float $minimo, string $unidad): array
    {
        $bruto = round($cantidad * $precio, 4);
        $monto = $minimo !== null && $bruto < $minimo ? $minimo : $bruto;
        $texto = rtrim(rtrim(number_format($cantidad, 4, '.', ''), '0'), '.') . ' ' . $unidad . ' x $' . rtrim(rtrim(number_format($precio, 4, '.', ''), '0'), '.') . ($minimo !== null ? ' (min $' . (float) $minimo . ')' : '');

        return [$monto, $texto];
    }

    /** Agrega a una orden el cargo de un concepto del tarifario (con minimo y precio del cliente). */
    public function agregarDeTarifa(ServicioOrden $orden, SrvTarifa $t, float $cantidad, ?string $descripcion = null): SrvCargo
    {
        [$precio, $minimo] = $this->condiciones((int) $orden->cliente_id, $t);
        [$monto, $detalle] = $this->calcular($cantidad, $precio, $minimo, $t->unidad);

        return SrvCargo::create(['orden_id' => $orden->id, 'cliente_id' => $orden->cliente_id, 'tarifa_id' => $t->id, 'servicio_tipo' => $t->servicio_tipo, 'descripcion' => $descripcion ?: $t->nombre,
            'detalle' => $detalle, 'unidad' => $t->unidad, 'cantidad' => $cantidad, 'precio' => $precio, 'monto' => $monto, 'moneda' => $t->moneda ?: 'USD', 'awb_numero' => $orden->awb_numero,
            'estado_id' => Estado::idDe('alm_srv_cargo', 'pendiente')]);
    }

    /** Cargo manual: descripcion, cantidad y precio libres (sin minimo). */
    public function agregarManual(ServicioOrden $orden, string $descripcion, float $cantidad, float $precio, string $unidad = 'flat'): SrvCargo
    {
        return SrvCargo::create(['orden_id' => $orden->id, 'cliente_id' => $orden->cliente_id, 'servicio_tipo' => 'manual', 'descripcion' => $descripcion, 'detalle' => "$cantidad $unidad x \$$precio",
            'unidad' => $unidad, 'cantidad' => $cantidad, 'precio' => $precio, 'monto' => round($cantidad * $precio, 4), 'manual' => true, 'awb_numero' => $orden->awb_numero,
            'estado_id' => Estado::idDe('alm_srv_cargo', 'pendiente')]);
    }
}
