<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\ClienteFacturacion;
use App\Modulos\Aereo\Modelos\TarifaCliente;
use App\Modulos\Aereo\Modelos\TarifaConcepto;
use App\Modulos\Aereo\Servicios\ServicioTarifario;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas del tarifario: catalogo de conceptos, clientes con sus tarifas vigentes e historial, cambio de precio con vigencia y datos de facturacion. */
class TarifarioController extends Controller
{
    /** Catalogo de conceptos y lista de clientes con cuantas tarifas vigentes tiene cada uno. */
    public function index(): View
    {
        $clientes = Cliente::withoutGlobalScopes()->orderBy('nombre')->get(['id', 'nombre']);
        $conteo = TarifaCliente::where('es_vigente', 1)->selectRaw('cliente_id, count(*) n')->groupBy('cliente_id')->pluck('n', 'cliente_id');

        return view('aereo.tarifario.index', ['conceptos' => TarifaConcepto::with('estado')->orderBy('categoria')->orderBy('nombre')->get(), 'clientes' => $clientes, 'conteo' => $conteo, 'unidades' => TarifaConcepto::UNIDADES]);
    }

    /** Alta de un concepto nuevo en el catalogo. */
    public function crearConcepto(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate([
            'nombre' => ['required', 'string', 'max:120'], 'categoria' => ['nullable', 'string', 'max:30'], 'unidad' => ['required', 'in:' . implode(',', array_keys(TarifaConcepto::UNIDADES))],
            'tarifa_lista' => ['nullable', 'numeric', 'min:0'], 'cargo_minimo' => ['nullable', 'numeric', 'min:0'],
        ]);
        $d['codigo'] = \Illuminate\Support\Str::slug($d['nombre'], '_');
        if (TarifaConcepto::where('codigo', $d['codigo'])->exists()) {
            return back()->withInput()->with('error', 'Ya existe un concepto con ese nombre.');
        }
        $c = new TarifaConcepto($d + ['moneda' => 'USD']);
        $c->estado_id = Estado::idDe('tarifa_concepto', 'activo');
        $c->save();

        return redirect()->route('aereo.tarifario.index')->with('ok', 'Concepto creado.');
    }

    /** Ficha del cliente: datos de facturacion, tarifas vigentes y su historial. */
    public function cliente(int $id): View
    {
        $cliente = Cliente::withoutGlobalScopes()->findOrFail($id);
        $todas = TarifaCliente::with(['concepto', 'aerolinea'])->where('cliente_id', $id)->orderByDesc('vigente_desde')->get();

        return view('aereo.tarifario.cliente', [
            'cliente' => $cliente, 'fact' => ClienteFacturacion::where('cliente_id', $id)->first(), 'vigentes' => $todas->where('es_vigente', 1)->sortBy(fn ($t) => $t->concepto->nombre),
            'historial' => $todas->whereNull('es_vigente'), 'conceptos' => TarifaConcepto::conEstado('activo')->orderBy('nombre')->get(), 'aerolineas' => Aerolinea::conEstado('activo')->orderBy('nombre')->get(),
        ]);
    }

    /** Pone un precio nuevo con vigencia (cierra la version anterior; el historial queda). */
    public function cambiar(Request $peticion, int $id): RedirectResponse
    {
        Cliente::withoutGlobalScopes()->findOrFail($id);
        $d = $peticion->validate([
            'concepto_id' => ['required', 'exists:tarifa_conceptos,id'], 'aerolinea_id' => ['nullable', 'exists:aerolineas,id'], 'tarifa' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'cargo_minimo' => ['nullable', 'numeric', 'min:0'], 'vigente_desde' => ['required', 'date'], 'habilitada' => ['nullable', 'boolean'],
        ]);
        try {
            ServicioTarifario::cambiar($id, (int) $d['concepto_id'], $d['aerolinea_id'] ?? null, (float) $d['tarifa'], isset($d['cargo_minimo']) ? (float) $d['cargo_minimo'] : null, (bool) ($d['habilitada'] ?? true), Carbon::parse($d['vigente_desde']));
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('aereo.tarifario.cliente', $id)->with('ok', 'Tarifa actualizada.');
    }

    /** Guarda los datos de facturacion del cliente (los crea si no existen). */
    public function facturacion(Request $peticion, int $id): RedirectResponse
    {
        Cliente::withoutGlobalScopes()->findOrFail($id);
        $d = $peticion->validate([
            'razon_social' => ['nullable', 'string', 'max:160'], 'id_fiscal' => ['nullable', 'string', 'max:40'], 'numero_cuenta' => ['nullable', 'string', 'max:40'],
            'direccion_facturacion' => ['nullable', 'string', 'max:255'], 'condicion_pago_dias' => ['nullable', 'integer', 'min:0', 'max:365'], 'condicion_pago_texto' => ['nullable', 'string', 'max:20'],
            'base_peso' => ['required', 'in:cobrable,bruto'], 'cargos_automaticos' => ['nullable', 'boolean'],
        ]);
        $d['cargos_automaticos'] = (bool) ($d['cargos_automaticos'] ?? false);
        $f = ClienteFacturacion::where('cliente_id', $id)->first() ?? new ClienteFacturacion(['cliente_id' => $id]);
        $f->fill($d);
        if (! $f->exists) {
            $f->estado_id = Estado::idDe('cliente_facturacion', 'activo');
        }
        $f->save();

        return redirect()->route('aereo.tarifario.cliente', $id)->with('ok', 'Datos de facturación guardados.');
    }
}
