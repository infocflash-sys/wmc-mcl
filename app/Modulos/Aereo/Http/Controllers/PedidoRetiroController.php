<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Modulos\Aereo\Modelos\Booking;
use App\Modulos\Aereo\Modelos\PedidoRetiro;
use App\Modulos\Aereo\Modelos\Retiro;
use App\Nucleo\Documentos\ServicioDocumentos;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas de los pedidos de retiro del cliente: listado, alta desde un booking, edicion, documentos y proceso/cancelacion. */
class PedidoRetiroController extends ControladorAereo
{
    protected function encontrar(int $id): Model
    {
        return PedidoRetiro::findOrFail($id);
    }

    protected function rutaFicha(Model $modelo): string
    {
        return route('aereo.pedidos_retiro.show', $modelo->id);
    }

    /** Reglas de los datos del pedido. */
    private function reglas(): array
    {
        return [
            'aerolinea_texto' => ['nullable', 'string', 'max:80'], 'ubicacion_retiro' => ['nullable', 'string', 'max:160'], 'contacto' => ['nullable', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:40'], 'listo_desde' => ['nullable', 'date'], 'ultimo_dia_libre' => ['nullable', 'date', 'after_or_equal:listo_desde'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** Listado con filtro por estado; los solicitados se ordenan por ultimo dia libre (lo mas urgente primero). */
    public function index(Request $peticion): View
    {
        $estado = $peticion->validate(['estado' => ['nullable', 'string', 'max:20']])['estado'] ?? '';
        $consulta = PedidoRetiro::with(['booking.cliente', 'booking.vuelo', 'estado'])->orderByRaw('ultimo_dia_libre IS NULL, ultimo_dia_libre')->orderByDesc('id');
        if ($estado !== '') {
            $consulta->conEstado($estado);
        }

        return view('aereo.pedidos_retiro.index', ['pedidos' => $consulta->paginate(30)->withQueryString(), 'estado' => $estado, 'estados' => $this->estadosDe('pedido_retiro')]);
    }

    /** Formulario de alta para un booking. */
    public function create(Request $peticion): View
    {
        return view('aereo.pedidos_retiro.formulario', ['pedido' => new PedidoRetiro(['booking_id' => (int) $peticion->query('booking')]), 'booking' => Booking::with('cliente')->findOrFail((int) $peticion->query('booking'))]);
    }

    /** Crea el pedido en estado solicitado. */
    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate($this->reglas() + ['booking_id' => ['required', 'exists:aereo_bookings,id']]);
        $pedido = new PedidoRetiro($d);
        $pedido->estado_id = Estado::idDe('pedido_retiro', 'solicitado');
        $pedido->save();

        return redirect()->route('aereo.pedidos_retiro.show', $pedido->id)->with('ok', 'Pedido de retiro cargado.');
    }

    /** Ficha: datos, documentos adjuntos, orden PU asociada y acciones. */
    public function show(int $id): View
    {
        $p = PedidoRetiro::with(['booking.cliente', 'booking.vuelo', 'retiro', 'estado', 'documentos'])->findOrFail($id);

        return view('aereo.pedidos_retiro.show', [
            'p' => $p, 'ordenes' => Retiro::with('estado')->orderByDesc('id')->limit(50)->get(),
            'historial' => $p->historialEstados()->with(['estadoNuevo', 'estadoAnterior'])->get(),
        ]);
    }

    /** Edicion (solo solicitado). */
    public function edit(int $id): View|RedirectResponse
    {
        $p = PedidoRetiro::with('booking.cliente')->findOrFail($id);
        if (! $p->esEditable()) {
            return redirect()->route('aereo.pedidos_retiro.show', $id)->with('error', 'Solo se edita un pedido solicitado.');
        }

        return view('aereo.pedidos_retiro.formulario', ['pedido' => $p, 'booking' => $p->booking]);
    }

    /** Guarda los cambios (solo solicitado). */
    public function update(Request $peticion, int $id): RedirectResponse
    {
        $p = PedidoRetiro::findOrFail($id);
        if (! $p->esEditable()) {
            return redirect()->route('aereo.pedidos_retiro.show', $id)->with('error', 'Solo se edita un pedido solicitado.');
        }
        $p->update($peticion->validate($this->reglas()));

        return redirect()->route('aereo.pedidos_retiro.show', $id)->with('ok', 'Pedido actualizado.');
    }

    /** Sube un documento (nueva version si ya habia uno del mismo tipo). Solo mientras esta solicitado. */
    public function subirDocumento(Request $peticion, int $id): RedirectResponse
    {
        $p = PedidoRetiro::findOrFail($id);
        $d = $peticion->validate(['archivo' => ['required', 'file', 'max:15360']]);
        if (! $p->esEditable()) {
            return back()->with('error', 'Solo se suben documentos a un pedido solicitado.');
        }
        ServicioDocumentos::subir($p, 'documentacion_retiro', $d['archivo']);

        return redirect()->route('aereo.pedidos_retiro.show', $id)->with('ok', 'Documento cargado.');
    }

    /** Procesa el pedido enlazandolo (opcional) a una orden de retiro PU. */
    public function procesar(Request $peticion, int $id): RedirectResponse
    {
        $p = PedidoRetiro::findOrFail($id);
        $d = $peticion->validate(['retiro_id' => ['nullable', 'integer']]);
        try {
            if (! $p->estaEn('solicitado')) {
                throw new OperacionNoPermitida('Solo se procesa un pedido solicitado.');
            }
            $p->procesar($d['retiro_id'] ?? null);
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('aereo.pedidos_retiro.show', $id)->with('ok', 'Pedido procesado.');
    }
}
