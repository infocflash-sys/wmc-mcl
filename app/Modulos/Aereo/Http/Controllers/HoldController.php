<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Hold;
use App\Nucleo\Documentos\ServicioDocumentos;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas de los holds de carga: listado, alta sobre una guia, ficha con foto (versionada), instruccion y liberacion. */
class HoldController extends ControladorAereo
{
    /** Tipo con el que se guarda la foto del hold en `documentos`. */
    private const FOTO = 'foto_hold';

    protected function encontrar(int $id): Model
    {
        return Hold::findOrFail($id);
    }

    protected function rutaFicha(Model $modelo): string
    {
        return route('aereo.holds.show', $modelo->id);
    }

    /** Listado con filtro por AWB y por estado. */
    public function index(Request $peticion): View
    {
        $f = $peticion->validate(['q' => ['nullable', 'string', 'max:20'], 'estado' => ['nullable', 'string', 'max:30']]);

        $consulta = Hold::with(['guia.booking.cliente', 'guia.booking.vuelo', 'estado'])->orderByDesc('id');
        if (! empty($f['q'])) {
            $consulta->whereHas('guia', fn ($q) => $q->where('awb_normalizado', 'like', '%' . preg_replace('/\D/', '', $f['q']) . '%'));
        }
        if (! empty($f['estado'])) {
            $consulta->conEstado($f['estado']);
        }

        return view('aereo.holds.index', ['holds' => $consulta->paginate(30)->withQueryString(), 'filtros' => $f, 'estados' => $this->estadosDe('hold')]);
    }

    /** Formulario para informar un hold sobre una guia. */
    public function create(Request $peticion): View
    {
        $guia = Guia::with('booking.cliente', 'booking.vuelo')->findOrFail($peticion->integer('guia'));

        return view('aereo.holds.formulario', ['guia' => $guia]);
    }

    /** Informa el hold: queda "informado" a la espera de la foto. */
    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate(['guia_id' => ['required', 'exists:aereo_guias,id'], 'tiene_bolsa' => ['nullable', 'boolean'], 'tiene_caja' => ['nullable', 'boolean']]);
        $guia = Guia::findOrFail($d['guia_id']);
        if ($guia->estaEn('cancelada')) {
            return back()->withInput()->with('error', 'La guía está cancelada: no admite un hold.');
        }

        $hold = new Hold(['guia_id' => $guia->id, 'tiene_bolsa' => $peticion->boolean('tiene_bolsa'), 'tiene_caja' => $peticion->boolean('tiene_caja')]);
        $hold->estado_id = Estado::idDe('hold', 'informado');
        $hold->save();

        return redirect()->route('aereo.holds.show', $hold->id)->with('ok', 'Hold informado. Cargue la foto.');
    }

    /** Ficha: datos, foto vigente con sus versiones, acciones e historial. */
    public function show(int $id): View
    {
        $hold = Hold::with(['guia.booking.cliente', 'guia.booking.vuelo.aerolinea', 'estado'])->findOrFail($id);

        return view('aereo.holds.show', [
            'hold' => $hold, 'guia' => $hold->guia,
            'fotos' => $hold->documentos()->where('tipo', self::FOTO)->with('estado')->get(),
            'historial' => $hold->historialEstados()->with(['estadoNuevo', 'estadoAnterior'])->get(),
        ]);
    }

    /** Sube la foto del hold como la proxima version; si el hold estaba "informado" pasa a "foto tomada". */
    public function subirFoto(Request $peticion, int $id): RedirectResponse
    {
        $hold = Hold::findOrFail($id);
        $peticion->validate(['foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240']]);
        if ($hold->estaEn('completado')) {
            return back()->with('error', 'El hold está completado: reábralo para cambiar la foto.');
        }

        $doc = ServicioDocumentos::subir($hold, self::FOTO, $peticion->file('foto'));
        $hold->alSubirFoto();

        return redirect()->route('aereo.holds.show', $hold->id)->with('ok', "Foto cargada (versión {$doc->version}).");
    }

    /** Registra la instruccion del cliente "volar en otro vuelo" y completa el hold. */
    public function instruir(Request $peticion, int $id): RedirectResponse
    {
        $hold = Hold::findOrFail($id);
        $d = $peticion->validate([
            'vuelo_alterno_numero' => ['required', 'string', 'max:30'], 'vuelo_alterno_mawb' => ['nullable', 'string', 'max:30'],
            'vuelo_alterno_awb' => ['nullable', 'string', 'max:30'], 'vuelo_alterno_fecha' => ['nullable', 'date'],
        ]);

        try {
            $hold->instruirVolar($peticion->user()->id, $d);
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('aereo.holds.show', $hold->id)->with('ok', 'Instrucción registrada: hold completado.');
    }

    /** Libera el hold por decision de la autoridad y lo completa. */
    public function liberar(Request $peticion, int $id): RedirectResponse
    {
        $hold = Hold::findOrFail($id);
        $d = $peticion->validate(['liberado_por' => ['required', 'string', 'max:120'], 'notas_cbp' => ['nullable', 'string', 'max:2000']]);

        try {
            $hold->liberar($d['liberado_por'], $d['notas_cbp'] ?? null);
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('aereo.holds.show', $hold->id)->with('ok', 'Hold liberado y completado.');
    }
}
