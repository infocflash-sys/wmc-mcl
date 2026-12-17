<?php

namespace App\Modulos\Almacen\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Almacen\Modelos\AlmCargo;
use App\Modulos\Almacen\Modelos\AlmTarifa;
use App\Modulos\Almacen\Modelos\Despacho;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Almacen\Modelos\ServicioOrden;
use App\Modulos\Almacen\Modelos\SrvCargo;
use App\Modulos\Almacen\Modelos\SrvTarifa;
use App\Modulos\Almacen\Servicios\ServicioCargosAlmacen;
use App\Modulos\Almacen\Servicios\ServicioCargosBodega;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * CARGOS DE ALMACEN Y DE SERVICIOS DE BODEGA: lista con filtros, generacion automatica desde un recibo o un despacho, alta opcional/manual
 * y anulacion con motivo. Las reglas de calculo estan en los servicios `ServicioCargosAlmacen` y `ServicioCargosBodega`.
 */
class CargoAlmacenController extends Controller
{
    /** Lista de cargos del circuito elegido (almacen o bodega) con filtros de cliente y estado. */
    public function index(Request $peticion): View
    {
        $bodega = $peticion->circuito === 'bodega';
        $q = ($bodega ? SrvCargo::with(['cliente', 'estado', 'orden']) : AlmCargo::with(['cliente', 'estado']))->orderByDesc('id');
        $peticion->filled('estado') && $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));
        $peticion->filled('cliente') && $q->whereHas('cliente', fn ($c) => $c->where('nombre', 'like', '%' . $peticion->cliente . '%'));
        $campo = $bodega ? 'monto' : 'total';
        $pendiente = (clone $q)->reorder()->whereHas('estado', fn ($e) => $e->where('codigo', 'pendiente'))->sum($campo);

        return view('almacen.cargos.index', ['bodega' => $bodega, 'cargos' => $q->paginate(40)->withQueryString(), 'pendiente' => $pendiente,
            'conceptos' => $bodega ? SrvTarifa::orderBy('nombre')->get(['id', 'nombre']) : AlmTarifa::whereIn('evento', ['opcional', 'manual'])->orderBy('nombre')->get(['id', 'nombre'])]);
    }

    /** Genera los cargos automaticos de un recibo (recepcion) o de un despacho (despacho); no repite los que ya existen. */
    public function generar(Request $peticion, string $tipo, int $id, ServicioCargosAlmacen $s): RedirectResponse
    {
        if ($tipo === 'recibo') {
            $r = Recibo::findOrFail($id);
            $n = count($s->generar((int) $r->cliente_id, $s->propuestosDeRecepcion($r), recibo: $r));
        } else {
            $d = Despacho::findOrFail($id);
            $cliente = DB::table('alm_despacho_recibos as dr')->join('alm_recibos as r', 'r.id', '=', 'dr.recibo_id')->where('dr.despacho_id', $d->id)->value('r.cliente_id');
            abort_unless($cliente, 422, 'El despacho no tiene recibos para saber el cliente.');
            $n = count($s->generar((int) $cliente, $s->propuestosDeDespacho($d), despacho: $d));
        }

        return back()->with('ok', $n ? "$n cargo(s) generado(s)." : 'No había cargos nuevos para generar.');
    }

    /** Agrega un cargo opcional/manual de almacen o un cargo (de tarifario o manual) a una orden de bodega. */
    public function agregar(Request $peticion, ServicioCargosAlmacen $alm, ServicioCargosBodega $bod): RedirectResponse
    {
        $d = $peticion->validate(['circuito' => ['required', 'in:almacen,bodega'], 'cliente_id' => ['required_if:circuito,almacen', 'nullable', 'exists:clientes,id'], 'orden_id' => ['required_if:circuito,bodega', 'nullable', 'integer'],
            'recibo_id' => ['nullable', 'integer'], 'tarifa_id' => ['nullable', 'integer'], 'nombre' => ['nullable', 'max:160'], 'cantidad' => ['required', 'numeric', 'gt:0'], 'precio' => ['nullable', 'numeric', 'min:0'],
            'unidad' => ['nullable', 'max:20'], 'descripcion' => ['nullable', 'max:255']]);
        try {
            if ($d['circuito'] === 'almacen') {
                $alm->agregar((int) $d['cliente_id'], $d, $d['recibo_id'] ? Recibo::findOrFail($d['recibo_id']) : null);
            } else {
                $orden = ServicioOrden::findOrFail($d['orden_id']);
                $d['tarifa_id'] ? $bod->agregarDeTarifa($orden, SrvTarifa::findOrFail($d['tarifa_id']), (float) $d['cantidad'], $d['descripcion'] ?? null)
                    : $bod->agregarManual($orden, (string) ($d['nombre'] ?? $d['descripcion'] ?? 'Cargo manual'), (float) $d['cantidad'], (float) ($d['precio'] ?? 0), $d['unidad'] ?? 'flat');
            }
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Cargo agregado.');
    }

    /** Anula un cargo pendiente con motivo (un cargo liquidado se libera anulando su liquidacion). */
    public function anular(Request $peticion, string $circuito, int $id): RedirectResponse
    {
        $motivo = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']])['motivo'];
        $c = $circuito === 'bodega' ? SrvCargo::findOrFail($id) : AlmCargo::findOrFail($id);
        try {
            $c->cambiarEstado('anulado', $motivo);
            $c->update(['motivo_anulacion' => $motivo]);
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Cargo anulado.');
    }
}
