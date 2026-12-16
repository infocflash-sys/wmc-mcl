<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Modulos\Aereo\Modelos\Retiro;
use App\Modulos\Aereo\Modelos\RetiroLinea;
use App\Modulos\Aereo\Reglas\ReglaAwb;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas de las ordenes de retiro: listado, alta, edicion mientras es borrador, ficha con lineas y acciones de estado. */
class RetiroController extends ControladorAereo
{
    protected function encontrar(int $id): Model
    {
        return Retiro::findOrFail($id);
    }

    protected function rutaFicha(Model $modelo): string
    {
        return route('aereo.retiros.show', $modelo->id);
    }

    /** Reglas de los datos de cabecera de una orden. */
    private function reglasCabecera(): array
    {
        return [
            'empresa_transporte' => ['nullable', 'string', 'max:120'], 'agente_mcl' => ['nullable', 'string', 'max:120'],
            'ubicacion_retiro' => ['nullable', 'string', 'max:160'], 'ubicacion_entrega' => ['nullable', 'string', 'max:255'],
            'retiro_programado_en' => ['nullable', 'date'], 'notas' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** Listado con busqueda por numero, empresa o AWB y filtro por estado. */
    public function index(Request $peticion): View
    {
        $f = $peticion->validate(['q' => ['nullable', 'string', 'max:40'], 'estado' => ['nullable', 'string', 'max:30']]);
        $consulta = Retiro::with('estado')->withCount(['lineas as lineas_vigentes' => fn ($q) => $q->conEstado('vigente')])->orderByDesc('id');
        if (! empty($f['q'])) {
            $q = $f['q'];
            $digitos = preg_replace('/\D/', '', $q);
            $consulta->where(fn ($w) => $w->where('numero', 'like', "%{$q}%")->orWhere('empresa_transporte', 'like', "%{$q}%")
                ->orWhere('ubicacion_retiro', 'like', "%{$q}%")
                ->orWhereHas('lineas', fn ($l) => $l->where('awb_normalizado', 'like', '%' . ($digitos ?: $q) . '%')));
        }
        if (! empty($f['estado'])) {
            $consulta->conEstado($f['estado']);
        }

        return view('aereo.retiros.index', ['retiros' => $consulta->paginate(30)->withQueryString(), 'filtros' => $f, 'estados' => $this->estadosDe('retiro')]);
    }

    /** Formulario de alta. */
    public function create(): View
    {
        return view('aereo.retiros.formulario', ['retiro' => new Retiro()]);
    }

    /** Crea la orden en borrador (el numero lo otorga la numeracion) y pasa a su ficha para cargar las lineas. */
    public function store(Request $peticion): RedirectResponse
    {
        $retiro = new Retiro($peticion->validate($this->reglasCabecera()));
        $retiro->estado_id = Estado::idDe('retiro', 'borrador');
        $retiro->save();

        return redirect()->route('aereo.retiros.show', $retiro->id)->with('ok', "Orden {$retiro->numero} creada. Agregue las líneas.");
    }

    /** Ficha: cabecera, lineas (vigentes y anuladas), acciones e historial. */
    public function show(int $id): View
    {
        $retiro = Retiro::with('estado')->findOrFail($id);

        return view('aereo.retiros.show', [
            'retiro' => $retiro, 'lineas' => $retiro->lineas()->with(['cliente', 'estado'])->orderBy('id')->get(),
            'clientes' => Cliente::conEstado('activo')->orderBy('nombre')->pluck('nombre', 'id'),
            'historial' => $retiro->historialEstados()->with(['estadoNuevo', 'estadoAnterior'])->get(),
        ]);
    }

    /** Formulario de edicion (solo en borrador). */
    public function edit(int $id): View|RedirectResponse
    {
        $retiro = Retiro::findOrFail($id);
        if (! $retiro->esEditable()) {
            return redirect()->route('aereo.retiros.show', $id)->with('error', 'Solo se edita una orden en borrador.');
        }

        return view('aereo.retiros.formulario', ['retiro' => $retiro]);
    }

    /** Guarda los cambios de la cabecera (solo en borrador). */
    public function update(Request $peticion, int $id): RedirectResponse
    {
        $retiro = Retiro::findOrFail($id);
        if (! $retiro->esEditable()) {
            return redirect()->route('aereo.retiros.show', $id)->with('error', 'Solo se edita una orden en borrador.');
        }
        $retiro->update($peticion->validate($this->reglasCabecera()));

        return redirect()->route('aereo.retiros.show', $id)->with('ok', 'Orden actualizada.');
    }

    /** Agrega una linea (cliente, AWB, pallet, piezas y peso) a una orden en borrador. */
    public function agregarLinea(Request $peticion, int $id): RedirectResponse
    {
        $retiro = Retiro::findOrFail($id);
        $d = $peticion->validate([
            'cliente_id' => ['nullable', 'exists:clientes,id'], 'awb' => ['nullable', 'string', 'max:24', new ReglaAwb()],
            'pmc' => ['nullable', 'string', 'max:40'], 'piezas' => ['required', 'integer', 'min:0', 'max:1000000'],
            'peso_kg' => ['required', 'numeric', 'min:0', 'max:99999999'], 'aerolinea_texto' => ['nullable', 'string', 'max:80'],
            'orden_trabajo' => ['nullable', 'string', 'max:60'],
        ]);
        try {
            RetiroLinea::create($d + [
                'retiro_id' => $retiro->id, 'cliente_texto' => isset($d['cliente_id']) ? Cliente::find($d['cliente_id'])?->nombre : null,
                'awb_normalizado' => ! empty($d['awb']) ? preg_replace('/\D/', '', $d['awb']) : null, 'estado_id' => Estado::idDe('retiro_linea', 'vigente'),
            ]);
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('aereo.retiros.show', $id)->with('ok', 'Línea agregada.');
    }

    /** Anula una linea (con motivo): nunca se borra. Solo mientras la orden esta en borrador. */
    public function anularLinea(Request $peticion, int $id, int $lineaId): RedirectResponse
    {
        $retiro = Retiro::findOrFail($id);
        $motivo = trim((string) $peticion->validate(['motivo' => ['required', 'string', 'max:255']])['motivo']);
        $linea = RetiroLinea::where('retiro_id', $retiro->id)->findOrFail($lineaId);
        if (! $retiro->esEditable() || ! $linea->estaEn('vigente')) {
            return back()->with('error', 'La línea no se puede anular en el estado actual.');
        }
        $linea->cambiarEstado('anulada', $motivo);

        return redirect()->route('aereo.retiros.show', $id)->with('ok', 'Línea anulada.');
    }
}
