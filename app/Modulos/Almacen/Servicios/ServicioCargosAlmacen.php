<?php

namespace App\Modulos\Almacen\Servicios;

use App\Modulos\Almacen\Modelos\AlmCargo;
use App\Modulos\Almacen\Modelos\AlmTarifa;
use App\Modulos\Almacen\Modelos\AlmTarifaCliente;
use App\Modulos\Almacen\Modelos\Despacho;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;

/**
 * CARGOS DE ALMACEN. Reglas de la referencia, verificadas con sus 1.045 cargos (cantidad x precio = total en el 100 %; precio igual al de lista
 * o al del cliente en el 97,6 %; el resto son precios editados a mano en el cargo):
 *  - RECEPCION (al recibir el WR): "Unloading" = metros cubicos del recibo x precio; si la carga es BOND, tambien "Bonded Fee" (1 por WR).
 *  - DESPACHO (al despachar el contenedor): "Export Docs Fee" (1 por BL, no en LCL), "Loading 20'/40' Forklift o By Hand" segun tamano (40HC cuenta como 40')
 *    y manipulacion, y "Drayage 20'/40'" solo si el despacho lleva drayage. LCL no lleva carga/drayage.
 *  - OPCIONAL y MANUAL: los elige una persona (cantidad libre; el manual puede tener cualquier concepto y precio).
 * El precio sale del precio propio del cliente si existe (tiene prioridad) y si no del tarifario de lista. El almacenaje por dia/pallet NO se
 * calcula solo: la referencia descuenta dias libres y un periodo que no se pudo reconstruir con los datos (se carga a mano como cargo manual).
 */
class ServicioCargosAlmacen
{
    /** Precio de un concepto para un cliente: el propio del cliente si existe y esta activo, si no el de lista. [precio, id del precio de cliente|null] */
    public function precioPara(int $clienteId, AlmTarifa $t): array
    {
        $propio = AlmTarifaCliente::withoutGlobalScopes()->where('cliente_id', $clienteId)->where('tarifa_id', $t->id)->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'))->first();

        return $propio ? [(float) $propio->precio, $propio->id] : [(float) $t->precio, null];
    }

    /** Concepto activo del tarifario por nombre (null si no existe o esta inactivo). */
    private function concepto(string $nombre): ?AlmTarifa
    {
        return AlmTarifa::where('nombre', $nombre)->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'))->first();
    }

    /**
     * Cargos que corresponden a un recibo recien recibido: [concepto, cantidad]. Con la logica "max" del cliente la referencia a veces cobra
     * "In/Out Cargo" por pallet en lugar de "Unloading": probado contra sus datos, ni el mayor ni el menor de los dos explica la eleccion
     * (probablemente depende de la cantidad real de pallets), asi que NO se inventa la regla: se propone Unloading y In/Out se agrega a mano.
     */
    public function propuestosDeRecepcion(Recibo $r): array
    {
        $p = [];
        ($t = $this->concepto('Unloading')) && (float) $r->total_cbm > 0 && $p[] = [$t, (float) $r->total_cbm];
        $r->tipo_carga === 'BOND' && ($t = $this->concepto('Bonded Fee')) && $p[] = [$t, 1.0];

        return $p;
    }

    /** Cargos que corresponden a un despacho de contenedor: [concepto, cantidad]. */
    public function propuestosDeDespacho(Despacho $d): array
    {
        $p = [];
        ($t = $this->concepto('Export Docs Fee')) && $p[] = [$t, 1.0];
        $tam = str_starts_with((string) $d->contenedor_tamano, '40') ? '40' : ($d->contenedor_tamano === '20' ? '20' : null);
        if ($tam) {
            $carga = AlmTarifa::where('evento', 'despacho')->where('contenedor_tamano', $tam)->where('loading_tipo', $d->tipo_carga_manipulacion ?: 'forklift')
                ->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'))->first();
            $carga && $p[] = [$carga, 1.0];
            $d->drayage && ($t = AlmTarifa::where('evento', 'despacho')->where('nombre', "Drayage {$tam}'")->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'))->first()) && $p[] = [$t, 1.0];
        }

        return $p;
    }

    /** Crea los cargos propuestos que todavia no existan (misma fila de tarifario y mismo recibo/despacho, no anulados). Devuelve los creados. */
    public function generar(int $clienteId, array $propuestos, ?Recibo $recibo = null, ?Despacho $despacho = null): array
    {
        $creados = [];
        foreach ($propuestos as [$t, $cantidad]) {
            $existe = AlmCargo::withoutGlobalScopes()->where('tarifa_id', $t->id)->where('recibo_id', $recibo?->id)->where('despacho_id', $despacho?->id)
                ->whereHas('estado', fn ($e) => $e->where('codigo', '!=', 'anulado'))->exists();
            if ($existe) {
                continue;
            }
            [$precio, $propio] = $this->precioPara($clienteId, $t);
            $creados[] = $this->crear($clienteId, $t, $cantidad, $precio, $propio, $recibo?->id, $despacho?->id);
        }

        return $creados;
    }

    /** Cargo opcional o manual: el concepto es del tarifario (opcional) o libre (manual, con nombre, unidad y precio propios). */
    public function agregar(int $clienteId, array $d, ?Recibo $recibo = null, ?Despacho $despacho = null): AlmCargo
    {
        if (! empty($d['tarifa_id'])) {
            $t = AlmTarifa::findOrFail($d['tarifa_id']);
            [$precio, $propio] = $this->precioPara($clienteId, $t);

            return $this->crear($clienteId, $t, (float) $d['cantidad'], isset($d['precio']) && $d['precio'] !== '' ? (float) $d['precio'] : $precio, $propio, $recibo?->id, $despacho?->id, $t->evento === 'manual', $d['descripcion'] ?? null);
        }
        if (empty($d['nombre']) || ! isset($d['precio'])) {
            throw new OperacionNoPermitida('Un cargo manual necesita nombre y precio.');
        }

        return AlmCargo::create(['cliente_id' => $clienteId, 'recibo_id' => $recibo?->id, 'despacho_id' => $despacho?->id, 'evento' => 'manual', 'nombre' => $d['nombre'], 'unidad' => $d['unidad'] ?? 'flat',
            'cantidad' => $d['cantidad'], 'precio' => $d['precio'], 'total' => round((float) $d['cantidad'] * (float) $d['precio'], 4), 'manual' => true, 'descripcion' => $d['descripcion'] ?? null,
            'estado_id' => Estado::idDe('alm_cargo', 'pendiente')]);
    }

    /** Crea una fila de cargo con el total a 4 decimales (la referencia no redondea a centavos). */
    private function crear(int $clienteId, AlmTarifa $t, float $cantidad, float $precio, ?int $propio, ?int $reciboId, ?int $despachoId, bool $manual = false, ?string $nota = null): AlmCargo
    {
        return AlmCargo::create(['cliente_id' => $clienteId, 'recibo_id' => $reciboId, 'despacho_id' => $despachoId, 'tarifa_id' => $t->id, 'tarifa_cliente_id' => $propio, 'evento' => $t->evento,
            'nombre' => $t->nombre, 'unidad' => $t->unidad, 'cantidad' => $cantidad, 'precio' => $precio, 'total' => round($cantidad * $precio, 4), 'moneda' => $t->moneda, 'cargo_tipo' => $t->cargo_tipo,
            'manual' => $manual, 'descripcion' => $nota, 'estado_id' => Estado::idDe('alm_cargo', 'pendiente')]);
    }
}
