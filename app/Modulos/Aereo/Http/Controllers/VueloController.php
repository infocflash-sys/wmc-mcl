<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Modulos\Aereo\Modelos\Vuelo;
use App\Modulos\Maestros\Modelos\Aerolinea;
use App\Modulos\Maestros\Modelos\Aeropuerto;
use App\Nucleo\Estados\Estado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Pantallas del vuelo: listado con filtros, alta, edicion, ficha con sus bookings y acciones de estado. */
class VueloController extends ControladorAereo
{
    protected function encontrar(int $id): Model
    {
        return Vuelo::findOrFail($id);
    }

    protected function rutaFicha(Model $modelo): string
    {
        return route('aereo.vuelos.show', $modelo->id);
    }

    public function index(Request $peticion): View
    {
        $f = $peticion->validate([
            'q' => ['nullable', 'string', 'max:20'], 'estado' => ['nullable', 'string', 'max:30'],
            'aerolinea_id' => ['nullable', 'integer'], 'desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date'],
        ]);

        $consulta = Vuelo::with(['aerolinea', 'origen', 'destino', 'estado'])->withCount('bookings')->orderByDesc('salida_programada');
        if (! empty($f['q'])) {
            $consulta->where('numero_vuelo', 'like', '%' . $f['q'] . '%');
        }
        if (! empty($f['estado'])) {
            $consulta->conEstado($f['estado']);
        }
        if (! empty($f['aerolinea_id'])) {
            $consulta->where('aerolinea_id', $f['aerolinea_id']);
        }
        if (! empty($f['desde'])) {
            $consulta->where('salida_programada', '>=', Carbon::parse($f['desde'])->startOfDay());
        }
        if (! empty($f['hasta'])) {
            $consulta->where('salida_programada', '<=', Carbon::parse($f['hasta'])->endOfDay());
        }

        return view('aereo.vuelos.index', [
            'vuelos' => $consulta->paginate(25)->withQueryString(),
            'filtros' => $f,
            'estados' => $this->estadosDe('vuelo'),
            'aerolineas' => Aerolinea::orderBy('nombre')->get(),
        ]);
    }

    public function create(): View
    {
        return view('aereo.vuelos.formulario', ['vuelo' => new Vuelo(), ...$this->listas()]);
    }

    public function store(Request $peticion): RedirectResponse
    {
        $datos = $this->validar($peticion);
        $vuelo = new Vuelo($datos);
        $vuelo->estado_id = Estado::idDe('vuelo', 'borrador');
        $vuelo->save();

        return redirect()->route('aereo.vuelos.show', $vuelo->id)->with('ok', 'Vuelo creado en borrador.');
    }

    public function show(int $id): View
    {
        $vuelo = Vuelo::with(['aerolinea', 'origen', 'destino', 'estado'])->findOrFail($id);

        return view('aereo.vuelos.show', [
            'vuelo' => $vuelo,
            'bookings' => $vuelo->bookings()->with(['cliente', 'tipo', 'estado'])->withCount('guias')->orderBy('id')->get(),
            'sinDespachar' => $vuelo->guiasSinDespachar(),
            'historial' => $vuelo->historialEstados()->with(['estadoNuevo', 'estadoAnterior'])->get(),
        ]);
    }

    public function edit(int $id): View
    {
        $vuelo = Vuelo::findOrFail($id);
        abort_unless($vuelo->admiteBookings(), 403, 'Un vuelo cerrado o cancelado no se edita (reabralo si corresponde).');

        return view('aereo.vuelos.formulario', ['vuelo' => $vuelo, ...$this->listas()]);
    }

    public function update(Request $peticion, int $id): RedirectResponse
    {
        $vuelo = Vuelo::findOrFail($id);
        abort_unless($vuelo->admiteBookings(), 403, 'Un vuelo cerrado o cancelado no se edita.');
        $vuelo->fill($this->validar($peticion, $vuelo))->save();

        return redirect()->route('aereo.vuelos.show', $vuelo->id)->with('ok', 'Vuelo actualizado.');
    }

    private function listas(): array
    {
        return ['aerolineas' => Aerolinea::conEstado('activo')->orderBy('nombre')->get(), 'aeropuertos' => Aeropuerto::conEstado('activo')->orderBy('codigo_iata')->get()];
    }

    /**
     * Valida y convierte las horas: el usuario las escribe en la hora LOCAL del aeropuerto de origen y
     * se guardan en UTC (corrige las zonas horarias mezcladas de la plataforma de referencia).
     */
    private function validar(Request $peticion, ?Vuelo $vuelo = null): array
    {
        $d = $peticion->validate([
            'aerolinea_id' => ['required', 'exists:aerolineas,id'],
            'numero_vuelo' => ['required', 'string', 'max:12'],
            'origen_aeropuerto_id' => ['required', 'exists:aeropuertos,id'],
            'destino_aeropuerto_id' => ['required', 'exists:aeropuertos,id', 'different:origen_aeropuerto_id'],
            'salida_programada' => ['required', 'date'],
            'corte_documentos' => ['nullable', 'date'],
            'compartido' => ['nullable', 'boolean'],
        ], ['destino_aeropuerto_id.different' => 'El destino debe ser distinto del origen.']);

        $zona = Aeropuerto::findOrFail($d['origen_aeropuerto_id'])->zona_horaria ?: 'UTC';
        $salida = Carbon::parse($d['salida_programada'], $zona)->utc();
        $corte = ! empty($d['corte_documentos']) ? Carbon::parse($d['corte_documentos'], $zona)->utc() : null;

        if ($corte && $corte->gt($salida)) {
            abort(redirect()->back()->withInput()->withErrors(['corte_documentos' => 'El corte de documentos no puede ser posterior a la salida.']));
        }

        $d['numero_vuelo'] = mb_strtoupper(trim($d['numero_vuelo']));
        $d['salida_programada'] = $salida;
        $d['corte_documentos'] = $corte;
        $d['compartido'] = (bool) ($d['compartido'] ?? false);

        // Mismo vuelo (aerolinea + numero + salida) no se repite.
        $repetido = Vuelo::where('aerolinea_id', $d['aerolinea_id'])->where('numero_vuelo', $d['numero_vuelo'])
            ->where('salida_programada', $salida)->when($vuelo, fn ($q) => $q->where('id', '!=', $vuelo->id))->exists();
        if ($repetido) {
            abort(redirect()->back()->withInput()->withErrors(['numero_vuelo' => 'Ya existe ese vuelo para esa aerolínea y horario de salida.']));
        }

        return $d;
    }
}
