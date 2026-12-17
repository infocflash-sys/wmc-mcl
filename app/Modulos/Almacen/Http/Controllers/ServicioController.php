<?php

namespace App\Modulos\Almacen\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Administracion\Modelos\Numeracion;
use App\Modulos\Almacen\Modelos\ServicioEntrega;
use App\Modulos\Almacen\Modelos\ServicioInspeccion;
use App\Modulos\Almacen\Modelos\ServicioItem;
use App\Modulos\Almacen\Modelos\ServicioOrden;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * SERVICIOS DE BODEGA: lista y alta de ordenes de servicio (SO), ficha con sus servicios, guias, inspecciones, entregas (DO) y
 * documentos, y las acciones del circuito (avanzar, anular con motivo, agregar y completar servicios, registrar inspecciones y entregas).
 * No hay borrado: lo equivocado se anula con motivo.
 */
class ServicioController extends Controller
{
    /** Lista con buscador y filtro de estado, y el formulario de alta. */
    public function index(Request $peticion): View
    {
        $q = ServicioOrden::with(['cliente', 'estado'])->withCount('items')->orderByDesc('id');
        $peticion->filled('q') && $q->where(fn ($w) => $w->where('numero', 'like', '%' . $peticion->q . '%')->orWhere('awb_numero', 'like', '%' . $peticion->q . '%')->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', '%' . $peticion->q . '%')));
        $peticion->filled('estado') && $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));

        return view('almacen.servicios.index', ['ordenes' => $q->paginate(40)->withQueryString(), 'clientes' => Cliente::withoutGlobalScopes()->conEstado('activo')->orderBy('nombre')->get()]);
    }

    /** Crea una orden de servicio (queda solicitada, con su numero SO-AAMMDD-NNNN). */
    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate([
            'cliente_id' => ['required', 'exists:clientes,id'], 'awb_numero' => ['nullable', 'string', 'max:40'], 'referencia' => ['nullable', 'string', 'max:60'],
            'piezas_declaradas' => ['nullable', 'integer', 'min:0'], 'peso_declarado_kg' => ['nullable', 'numeric', 'min:0'], 'descripcion_carga' => ['nullable', 'string', 'max:160'],
            'tipo_carga' => ['required', 'in:GENERAL,DG,SPECIAL,OTHER'], 'modo_carga' => ['required', 'in:LOC,BOND'], 'notas' => ['nullable', 'string', 'max:255'],
        ]);
        $orden = ServicioOrden::solicitar($d + ['solo_transporte' => $peticion->boolean('solo_transporte')]);

        return redirect()->route('almacen.servicios.show', $orden->id)->with('ok', "Orden {$orden->numero} creada.");
    }

    /** Ficha de la orden con todo lo que cuelga de ella. */
    public function show(int $id): View
    {
        $orden = ServicioOrden::with(['cliente', 'estado', 'recibo', 'items.estado', 'awbs', 'inspecciones', 'entregas.estado', 'entregas.empresa', 'documentos'])->findOrFail($id);

        return view('almacen.servicios.show', ['orden' => $orden]);
    }

    /** Avanza la orden al estado indicado (los hitos de fecha se completan solos). */
    public function avanzar(Request $peticion, int $id): RedirectResponse
    {
        $orden = ServicioOrden::findOrFail($id);
        $codigo = $peticion->validate(['estado' => ['required', 'in:ingresada,recibida,en_proceso,completada']])['estado'];

        return $this->intentar(fn () => $orden->avanzar($codigo), 'Orden pasada a ' . $codigo . '.');
    }

    /** Anula la orden con motivo. */
    public function anular(Request $peticion, int $id): RedirectResponse
    {
        $orden = ServicioOrden::findOrFail($id);
        $motivo = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']])['motivo'];

        return $this->intentar(fn () => $orden->anular($motivo), 'Orden anulada.');
    }

    /** Agrega un servicio a la orden. */
    public function item(Request $peticion, int $id): RedirectResponse
    {
        $orden = ServicioOrden::findOrFail($id);
        $d = $peticion->validate(['tipo' => ['required', 'string', 'max:30', 'regex:/^[a-z_0-9]+$/'], 'metodo' => ['nullable', 'string', 'max:20'], 'cantidad' => ['nullable', 'string', 'max:60'], 'notas' => ['nullable', 'string', 'max:255']]);

        return $this->intentar(fn () => $orden->agregarItem($d), 'Servicio agregado.');
    }

    /** Cambia el estado de un servicio de la orden (iniciar, completar o anular con motivo). */
    public function itemEstado(Request $peticion, int $id, int $itemId): RedirectResponse
    {
        $item = ServicioItem::where('orden_id', $id)->findOrFail($itemId);
        $d = $peticion->validate(['estado' => ['required', 'in:en_proceso,completado,anulado'], 'motivo' => ['nullable', 'string', 'max:255']]);
        abort_if($d['estado'] === 'anulado' && ! $peticion->user()->tienePermiso('almacen.servicios.anular'), 403);

        return $this->intentar(function () use ($item, $d) {
            $item->cambiarEstado($d['estado'], $d['motivo'] ?? null);
            $campo = ['en_proceso' => 'iniciado_en', 'completado' => 'completado_en'][$d['estado']] ?? null;
            $campo && ! $item->{$campo} && $item->forceFill([$campo => now()])->save();
        }, 'Servicio actualizado.');
    }

    /** Registra una inspeccion de la orden. */
    public function inspeccion(Request $peticion, int $id): RedirectResponse
    {
        $orden = ServicioOrden::findOrFail($id);
        $d = $peticion->validate(['awb_numero' => ['nullable', 'string', 'max:40'], 'metodo' => ['nullable', 'string', 'max:20'], 'piezas_inspeccionadas' => ['nullable', 'integer', 'min:0'], 'piezas_total' => ['nullable', 'integer', 'min:0'],
            'resultado' => ['nullable', 'string', 'max:20'], 'ccsf_numero' => ['nullable', 'string', 'max:40'], 'notas' => ['nullable', 'string', 'max:255']]);
        ServicioInspeccion::create($d + ['orden_id' => $orden->id, 'inspector' => $peticion->user()->nombre, 'inspeccionada_en' => now(), 'estado_id' => Estado::idDe('alm_servicio_inspeccion', 'registrada')]);

        return back()->with('ok', 'Inspección registrada.');
    }

    /** Emite la orden de entrega (DO) de la orden, con su numero WS-DO-NNNNN. */
    public function entrega(Request $peticion, int $id): RedirectResponse
    {
        $orden = ServicioOrden::findOrFail($id);
        $d = $peticion->validate(['retiro_desde' => ['nullable', 'string', 'max:120'], 'entregar_en' => ['nullable', 'string', 'max:130'], 'piezas' => ['nullable', 'integer', 'min:0'], 'peso_kg' => ['nullable', 'numeric', 'min:0']]);

        return $this->intentar(function () use ($orden, $d) {
            abort_if($orden->estaEn('anulada') || $orden->estaEn('facturada'), 403, 'La orden ya no admite entregas.');
            ServicioEntrega::create($d + ['numero' => Numeracion::tomar('servicio_entrega'), 'orden_id' => $orden->id, 'cliente_id' => $orden->cliente_id, 'awb_numero' => $orden->awb_numero, 'estado_id' => Estado::idDe('alm_servicio_entrega', 'activa')]);
        }, 'Orden de entrega emitida.');
    }

    /** Marca la entrega como entregada (pasa por completa si hace falta) y completa la fecha. */
    public function entregada(int $id, int $entregaId): RedirectResponse
    {
        $entrega = ServicioEntrega::where('orden_id', $id)->findOrFail($entregaId);

        return $this->intentar(function () use ($entrega) {
            $entrega->cambiarEstado('entregada');
            $entrega->forceFill(['entregada_en' => $entrega->entregada_en ?? now()])->save();
        }, 'Entrega registrada.');
    }

    /** Ejecuta una accion y devuelve el resultado con aviso; las reglas de negocio vuelven como error. */
    private function intentar(\Closure $accion, string $mensaje): RedirectResponse
    {
        try {
            $accion();
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', $mensaje);
    }
}
