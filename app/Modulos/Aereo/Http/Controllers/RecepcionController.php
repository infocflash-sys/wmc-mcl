<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Modulos\Aereo\Modelos\Bulto;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Recepcion;
use App\Modulos\Aereo\Modelos\TipoCarga;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Pantallas de la recepcion fisica: listado, alta sobre una guia, registro/anulacion de bultos y cierre. */
class RecepcionController extends ControladorAereo
{
    protected function encontrar(int $id): Model
    {
        return Recepcion::findOrFail($id);
    }

    protected function rutaFicha(Model $modelo): string
    {
        return route('aereo.recepciones.show', $modelo->id);
    }

    public function index(Request $peticion): View
    {
        $f = $peticion->validate(['q' => ['nullable', 'string', 'max:20'], 'estado' => ['nullable', 'string', 'max:30']]);

        $consulta = Recepcion::with(['guia.booking.cliente', 'tipoCarga', 'estado'])->withCount('bultos')->orderByDesc('id');
        if (! empty($f['q'])) {
            $consulta->whereHas('guia', fn ($q) => $q->where('awb_normalizado', 'like', '%' . preg_replace('/\D/', '', $f['q']) . '%'));
        }
        if (! empty($f['estado'])) {
            $consulta->conEstado($f['estado']);
        }

        return view('aereo.recepciones.index', ['recepciones' => $consulta->paginate(30)->withQueryString(), 'filtros' => $f, 'estados' => $this->estadosDe('recepcion')]);
    }

    public function create(Request $peticion): View
    {
        $guia = Guia::with('booking.cliente')->findOrFail($peticion->integer('guia'));
        abort_unless($guia->estaEn('pendiente') || $guia->estaEn('recibida_parcial'), 403, 'Esta guía no admite nuevas recepciones.');

        return view('aereo.recepciones.formulario', ['guia' => $guia, 'tipos' => TipoCarga::conEstado('activo')->orderBy('nombre')->get(), 'recibidas' => $guia->piezasRecibidas(), 'empresas' => \App\Modulos\Maestros\Modelos\EmpresaTransporte::conEstado('activo')->orderBy('nombre')->get()]);
    }

    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate([
            'guia_id' => ['required', 'exists:aereo_guias,id'],
            'tipo_carga_id' => ['required', 'exists:aereo_tipos_carga,id'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'empresa_transporte_id' => ['nullable', 'exists:empresas_transporte,id'], 'empresa_transporte_nueva' => ['nullable', 'string', 'max:120'],
        ]);
        $d['empresa_transporte_id'] = \App\Modulos\Maestros\Modelos\EmpresaTransporte::buscarOCrear($d['empresa_transporte_nueva'] ?? null)?->id ?? $d['empresa_transporte_id'] ?? null;   // si escribe una nueva, se busca o crea sin duplicar
        unset($d['empresa_transporte_nueva']);
        $guia = Guia::findOrFail($d['guia_id']);
        if (! ($guia->estaEn('pendiente') || $guia->estaEn('recibida_parcial'))) {
            return back()->withInput()->with('error', 'Esta guía no admite nuevas recepciones (ya está recibida, despachada o cancelada).');
        }

        $recepcion = new Recepcion($d);
        $recepcion->estado_id = Estado::idDe('recepcion', 'pendiente_fisica');
        $recepcion->save();

        return redirect()->route('aereo.recepciones.show', $recepcion->id)->with('ok', 'Recepción abierta. Registre los bultos.');
    }

    public function show(int $id): View
    {
        $recepcion = Recepcion::with(['guia.booking.cliente', 'guia.booking.vuelo.aerolinea', 'tipoCarga', 'estado'])->findOrFail($id);
        $guia = $recepcion->guia;
        $recibidas = $guia->piezasRecibidas();

        return view('aereo.recepciones.show', [
            'recepcion' => $recepcion,
            'guia' => $guia,
            'bultos' => $recepcion->bultos()->with('estado')->orderBy('numero_pieza')->get(),
            'recibidas' => $recibidas,
            'siguiente' => $this->siguienteNumero($recepcion),
            'historial' => $recepcion->historialEstados()->with(['estadoNuevo', 'estadoAnterior'])->get(),
        ]);
    }

    /**
     * Registra uno o varios bultos iguales (cantidad) con numeros consecutivos. Todo o nada: si alguno
     * viola una regla (exceso de piezas, numero repetido) no se guarda ninguno.
     */
    public function registrarBultos(Request $peticion, int $id): RedirectResponse
    {
        $recepcion = Recepcion::findOrFail($id);
        $d = $peticion->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:' . \App\Nucleo\Configuracion\Parametros::obtener('aereo.max_bultos_por_carga', 500)],
            'numero_inicial' => ['required', 'integer', 'min:1', 'max:100000'],
            'peso_kg' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'largo_cm' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'ancho_cm' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'alto_cm' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'tipo_embalaje' => ['nullable', 'string', 'max:40'],
            'codigo_barras' => ['nullable', 'string', 'max:60'],
            'unidad_peso' => ['nullable', 'in:kg,lb'],
            'unidad_medida' => ['nullable', 'in:cm,in'],
        ]);
        // Defecto #17: lo tipeado (en kg/lb y cm/in) se guarda como original y se convierte a kg y cm para calcular.
        $up = $d['unidad_peso'] ?? 'kg';
        $um = $d['unidad_medida'] ?? 'cm';
        $tipeado = ['peso' => $d['peso_kg'] ?? null, 'largo' => $d['largo_cm'] ?? null, 'ancho' => $d['ancho_cm'] ?? null, 'alto' => $d['alto_cm'] ?? null];

        // Un solo codigo de barras no puede repartirse en varios bultos.
        if ($d['cantidad'] > 1 && ! empty($d['codigo_barras'])) {
            return back()->withInput()->withErrors(['codigo_barras' => 'El código de barras solo se admite al registrar un bulto a la vez.']);
        }
        // Un numero anulado en esta misma recepcion no se reutiliza (la clave unica de la base lo impediria).
        $usados = $recepcion->bultos()->whereBetween('numero_pieza', [$d['numero_inicial'], $d['numero_inicial'] + $d['cantidad'] - 1])->pluck('numero_pieza');
        if ($usados->isNotEmpty()) {
            return back()->withInput()->withErrors(['numero_inicial' => 'Ya se registró (o se anuló) en esta recepción la pieza ' . $usados->first() . '. Use otro número.']);
        }

        try {
            DB::transaction(function () use ($recepcion, $d, $tipeado, $up, $um) {
                for ($i = 0; $i < $d['cantidad']; $i++) {
                    $bulto = new Bulto([
                        'recepcion_id' => $recepcion->id,
                        'numero_pieza' => $d['numero_inicial'] + $i,
                        'codigo_barras' => $d['codigo_barras'] ?? null,
                        'peso_kg' => \App\Nucleo\Medidas::aKg($tipeado['peso'] === null ? null : (float) $tipeado['peso'], $up), 'peso_original' => $tipeado['peso'], 'peso_unidad' => $up,
                        'largo_cm' => \App\Nucleo\Medidas::aCm($tipeado['largo'] === null ? null : (float) $tipeado['largo'], $um), 'largo_original' => $tipeado['largo'],
                        'ancho_cm' => \App\Nucleo\Medidas::aCm($tipeado['ancho'] === null ? null : (float) $tipeado['ancho'], $um), 'ancho_original' => $tipeado['ancho'],
                        'alto_cm' => \App\Nucleo\Medidas::aCm($tipeado['alto'] === null ? null : (float) $tipeado['alto'], $um), 'alto_original' => $tipeado['alto'], 'medida_unidad' => $um,
                        'tipo_embalaje' => $d['tipo_embalaje'] ?? null,
                    ]);
                    $bulto->estado_id = Estado::idDe('bulto', 'recibido');
                    $bulto->save();
                }
            });
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('aereo.recepciones.show', $recepcion->id)->with('ok', $d['cantidad'] . ' bulto(s) registrado(s).');
    }

    /** Anula un bulto (nunca se borra) con motivo; la guia recalcula lo recibido. */
    public function anularBulto(Request $peticion, int $id, int $bultoId): RedirectResponse
    {
        $d = $peticion->validate(['motivo' => ['required', 'string', 'max:255']]);
        $recepcion = Recepcion::findOrFail($id);
        $bulto = Bulto::where('recepcion_id', $recepcion->id)->findOrFail($bultoId);

        try {
            $bulto->anular($d['motivo']);
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('aereo.recepciones.show', $recepcion->id)->with('ok', "Bulto #{$bulto->numero_pieza} anulado.");
    }

    /** Primer numero libre de la guia: el menor entre 1 y las declaradas que no este vigente, o el maximo + 1. */
    private function siguienteNumero(Recepcion $recepcion): int
    {
        $usados = Bulto::whereHas('recepcion', fn ($q) => $q->where('guia_id', $recepcion->guia_id))
            ->where('estado_id', Estado::idDe('bulto', 'recibido'))->pluck('numero_pieza')->all();
        $enEsta = $recepcion->bultos()->pluck('numero_pieza')->all();
        $ocupados = array_flip(array_merge($usados, $enEsta));

        for ($n = 1; $n <= max(1, $recepcion->guia->piezas_declaradas); $n++) {
            if (! isset($ocupados[$n])) {
                return $n;
            }
        }

        return ($ocupados ? max(array_keys($ocupados)) : 0) + 1;
    }
}
