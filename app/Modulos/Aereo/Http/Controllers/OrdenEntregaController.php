<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\EntregaSeguimiento;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\OrdenEntrega;
use App\Modulos\Aereo\Modelos\OrdenEntregaGuia;
use App\Modulos\Aereo\Modelos\OrdenEntregaUld;
use App\Modulos\Aereo\Modelos\Uld;
use App\Modulos\Maestros\Modelos\EmpresaTransporte;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas de la orden de entrega (DO): lista, alta, ficha con guias/ULD, despacho y seguimiento del camion por hitos. */
class OrdenEntregaController extends Controller
{
    /** Lista de ordenes con buscador por numero y filtro de estado. */
    public function index(Request $peticion): View
    {
        $q = OrdenEntrega::with(['empresa', 'estado', 'seguimiento.estado'])->orderByDesc('id');
        if ($peticion->filled('q')) {
            $q->where('numero', 'like', '%' . $peticion->q . '%');
        }
        if ($peticion->filled('estado')) {
            $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));
        }

        return view('aereo.ordenes_entrega.index', ['ordenes' => $q->paginate(40)->withQueryString(), 'custodias' => OrdenEntrega::CUSTODIAS]);
    }

    /** Crea una orden en borrador. */
    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate([
            'metodo_custodia' => ['required', 'in:' . implode(',', array_keys(OrdenEntrega::CUSTODIAS))], 'sello_numero' => ['nullable', 'string', 'max:40'], 'escolta_nombre' => ['nullable', 'string', 'max:120'],
            'empresa' => ['nullable', 'string', 'max:120'], 'agente_mcl' => ['nullable', 'string', 'max:120'], 'aceptado_para' => ['nullable', 'string', 'max:60'],
        ]);
        $d['empresa_transporte_id'] = EmpresaTransporte::buscarOCrear($d['empresa'] ?? null)?->id;
        unset($d['empresa']);
        $o = OrdenEntrega::create($d + ['fecha' => now(), 'estado_id' => Estado::idDe('orden_entrega', 'borrador')]);

        return redirect()->route('aereo.ordenes_entrega.show', $o->id)->with('ok', "Orden {$o->numero} creada.");
    }

    /** Ficha: datos, guias, ULD y seguimiento. */
    public function show(int $id): View
    {
        $o = OrdenEntrega::with(['empresa', 'estado', 'seguimiento.estado'])->findOrFail($id);

        return view('aereo.ordenes_entrega.show', ['o' => $o, 'guias' => $o->guias()->with('guia')->get(), 'ulds' => $o->ulds()->get(), 'hitos' => EntregaSeguimiento::HITOS, 'custodias' => OrdenEntrega::CUSTODIAS]);
    }

    /** Agrega una guia por AWB (con o sin guion): toma piezas, kilos y vuelo de la guia del sistema. */
    public function agregarGuia(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['awb' => ['required', 'string', 'max:20']]);
        $awb = preg_replace('/\D/', '', $d['awb']);

        return $this->intentar(function () use ($id, $awb) {
            $o = $this->borrador($id);
            $guia = Guia::with('booking.vuelo.aerolinea')->where('awb_normalizado', $awb)->first() ?? throw new OperacionNoPermitida('No existe una guía con ese AWB.');
            if ($o->guias()->where('guia_id', $guia->id)->exists()) {
                throw new OperacionNoPermitida('La guía ya está en la orden.');
            }
            OrdenEntregaGuia::create(['orden_entrega_id' => $o->id, 'guia_id' => $guia->id, 'awb' => $awb, 'piezas' => $guia->piezas_declaradas, 'peso_kg' => $guia->peso_bruto_kg,
                'destino' => $guia->booking->vuelo->destino?->codigo_iata, 'aerolinea' => $guia->booking->vuelo->aerolinea->nombre, 'vuelo_numero' => $guia->booking->vuelo->numero_vuelo, 'estado_id' => Estado::idDe('orden_entrega_guia', 'activa')]);
        }, 'Guía agregada.');
    }

    /** Agrega una ULD por su numero (se enlaza a la ULD armada si existe). */
    public function agregarUld(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['uld_numero' => ['required', 'string', 'max:30']]);
        $numero = strtoupper(trim($d['uld_numero']));

        return $this->intentar(function () use ($id, $numero) {
            $o = $this->borrador($id);
            if ($o->ulds()->where('uld_numero', $numero)->exists()) {
                throw new OperacionNoPermitida('La ULD ya está en la orden.');
            }
            OrdenEntregaUld::create(['orden_entrega_id' => $o->id, 'uld_numero' => $numero, 'uld_id' => Uld::where('numero', $numero)->value('id'), 'estado_id' => Estado::idDe('orden_entrega_uld', 'activa')]);
        }, 'ULD agregada.');
    }

    /** Quita una guia o una ULD de la orden en borrador (queda inactiva, con motivo). */
    public function quitar(Request $peticion, int $id, string $tipo, int $itemId): RedirectResponse
    {
        abort_unless(in_array($tipo, ['guia', 'uld'], true), 404);
        $d = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']]);

        return $this->intentar(function () use ($id, $tipo, $itemId, $d) {
            $o = $this->borrador($id);
            $item = $tipo === 'guia' ? OrdenEntregaGuia::where('orden_entrega_id', $o->id)->findOrFail($itemId) : OrdenEntregaUld::where('orden_entrega_id', $o->id)->findOrFail($itemId);
            $item->cambiarEstado('inactiva', $d['motivo']);
        }, 'Quitado de la orden.');
    }

    /** Despacha la orden y abre su seguimiento. */
    public function despachar(int $id): RedirectResponse
    {
        return $this->intentar(fn () => $this->borrador($id)->despachar(), 'Orden despachada: ya se puede seguir el camión.');
    }

    /** Marca un hito del seguimiento del camion (en orden). */
    public function hito(int $id, string $hito): RedirectResponse
    {
        return $this->intentar(function () use ($id, $hito) {
            $seg = OrdenEntrega::findOrFail($id)->seguimiento ?? throw new OperacionNoPermitida('La orden todavía no tiene seguimiento (se abre al despacharla).');
            $seg->marcar($hito);
        }, 'Hito marcado.');
    }

    /** Orden en borrador (las despachadas no se modifican). */
    private function borrador(int $id): OrdenEntrega
    {
        $o = OrdenEntrega::findOrFail($id);
        if (! $o->estaEn('borrador')) {
            throw new OperacionNoPermitida('La orden ya fue despachada: no se modifica.');
        }

        return $o;
    }

    /** Ejecuta y devuelve con aviso u error de negocio. */
    private function intentar(\Closure $operacion, string $ok): RedirectResponse
    {
        try {
            $operacion();
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', $ok);
    }
}
