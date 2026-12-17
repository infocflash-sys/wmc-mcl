<?php

namespace App\Modulos\Almacen\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Almacen\Modelos\AlmTarifa;
use App\Modulos\Almacen\Modelos\AlmTarifaCliente;
use App\Modulos\Almacen\Modelos\SrvTarifa;
use App\Modulos\Almacen\Modelos\SrvTarifaCliente;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * TARIFARIO DE ALMACEN Y DE SERVICIOS DE BODEGA: precios de lista y precios propios por cliente. Cambiar un precio no toca los cargos ya
 * generados (el precio queda congelado en el cargo, como en la referencia); el cambio queda en la auditoria con valores antes/despues.
 */
class TarifarioController extends Controller
{
    /** Los dos tarifarios con sus precios por cliente. */
    public function index(): View
    {
        return view('almacen.tarifas.index', ['almacen' => AlmTarifa::with('estado')->orderBy('evento')->orderBy('orden')->get(), 'almacenCliente' => AlmTarifaCliente::with(['cliente', 'estado', 'tarifa'])->orderBy('cliente_id')->get(),
            'servicios' => SrvTarifa::with('estado')->orderBy('servicio_tipo')->orderBy('orden')->get(), 'serviciosCliente' => SrvTarifaCliente::with('estado')->orderBy('cliente_id')->get()->each->load('cliente'),
            'clientes' => Cliente::orderBy('nombre')->get(['id', 'nombre'])]);
    }

    /** Cambia el precio de lista de un concepto (y el minimo en servicios de bodega). */
    public function precio(Request $peticion, string $circuito, int $id): RedirectResponse
    {
        $d = $peticion->validate(['precio' => ['required', 'numeric', 'min:0', 'max:99999'], 'minimo_cargo' => ['nullable', 'numeric', 'min:0', 'max:99999']]);
        if ($circuito === 'almacen') {
            AlmTarifa::findOrFail($id)->update(['precio' => $d['precio']]);
        } else {
            SrvTarifa::findOrFail($id)->update(['precio' => $d['precio'], 'minimo_cargo' => $d['minimo_cargo'] ?? null]);
        }

        return back()->with('ok', 'Precio actualizado. Los cargos ya generados conservan el que tenían.');
    }

    /** Precio propio de un cliente para un concepto: si ya tiene uno activo se actualiza, si no se crea. */
    public function excepcion(Request $peticion, string $circuito): RedirectResponse
    {
        $d = $peticion->validate(['cliente_id' => ['required', 'exists:clientes,id'], 'tarifa_id' => ['required', 'integer'], 'precio' => ['required', 'numeric', 'min:0', 'max:99999'], 'minimo_cargo' => ['nullable', 'numeric', 'min:0']]);
        if ($circuito === 'almacen') {
            $t = AlmTarifa::findOrFail($d['tarifa_id']);
            $x = AlmTarifaCliente::where('cliente_id', $d['cliente_id'])->where('tarifa_id', $t->id)->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'))->first();
            $x ? $x->update(['precio' => $d['precio']]) : AlmTarifaCliente::create(['cliente_id' => $d['cliente_id'], 'tarifa_id' => $t->id, 'nombre' => $t->nombre, 'evento' => $t->evento,
                'unidad' => $t->unidad, 'precio' => $d['precio'], 'cargo_tipo' => $t->cargo_tipo, 'estado_id' => Estado::idDe('alm_tarifa_cliente', 'activa')]);
        } else {
            $t = SrvTarifa::findOrFail($d['tarifa_id']);
            $x = SrvTarifaCliente::where('cliente_id', $d['cliente_id'])->where('tarifa_id', $t->id)->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'))->first();
            $x ? $x->update(['precio' => $d['precio'], 'minimo_cargo' => $d['minimo_cargo'] ?? null]) : SrvTarifaCliente::create(['cliente_id' => $d['cliente_id'], 'tarifa_id' => $t->id,
                'precio' => $d['precio'], 'minimo_cargo' => $d['minimo_cargo'] ?? null, 'estado_id' => Estado::idDe('alm_srv_tarifa_cliente', 'activa')]);
        }

        return back()->with('ok', 'Precio del cliente guardado.');
    }
}
