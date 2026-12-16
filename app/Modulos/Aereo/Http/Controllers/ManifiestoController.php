<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\Guia;
use App\Modulos\Aereo\Modelos\Manifiesto;
use App\Modulos\Aereo\Servicios\ImportadorManifiesto;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas de manifiestos de bolsas: listado, ficha con sus bolsas y subida de un Excel/CSV como nueva version. */
class ManifiestoController extends Controller
{
    /** Listado de manifiestos (todas las versiones) con busqueda por AWB y filtro de vigentes. */
    public function index(Request $peticion): View
    {
        $f = $peticion->validate(['q' => ['nullable', 'string', 'max:30'], 'estado' => ['nullable', 'string', 'max:20']]);
        $consulta = Manifiesto::with(['guia.booking.cliente', 'estado'])->orderByDesc('id');
        if (! empty($f['q'])) {
            $digitos = preg_replace('/\D/', '', $f['q']);
            $consulta->whereHas('guia', fn ($g) => $g->where('awb_normalizado', 'like', '%' . ($digitos ?: $f['q']) . '%'));
        }
        if (! empty($f['estado'])) {
            $consulta->conEstado($f['estado']);
        }

        return view('aereo.manifiestos.index', ['manifiestos' => $consulta->paginate(30)->withQueryString(), 'filtros' => $f]);
    }

    /** Formulario de subida para una guia concreta. */
    public function create(Request $peticion): View
    {
        $guia = Guia::with('booking.cliente')->findOrFail((int) $peticion->query('guia'));

        return view('aereo.manifiestos.formulario', ['guia' => $guia]);
    }

    /** Importa el archivo como la proxima version del manifiesto de la guia. */
    public function store(Request $peticion, ImportadorManifiesto $importador): RedirectResponse
    {
        $d = $peticion->validate(['guia_id' => ['required', 'exists:aereo_guias,id'], 'archivo' => ['required', 'file', 'max:10240', 'mimes:xlsx,csv,txt']]);
        $guia = Guia::findOrFail($d['guia_id']);
        try {
            $r = $importador->importar($guia, $peticion->file('archivo'), $peticion->user()->name);
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }
        $m = $r['manifiesto'];
        $aviso = $m->coincide_piezas ? '' : " Atención: las bolsas ({$m->total_bolsas}) no coinciden con las piezas declaradas de la guía.";
        $aviso .= $r['repetidas'] ? " Se ignoraron {$r['repetidas']} códigos repetidos en el archivo." : '';

        return redirect()->route('aereo.manifiestos.show', $m->id)->with('ok', "Manifiesto versión {$m->version} cargado con {$m->total_bolsas} bolsas." . $aviso);
    }

    /** Ficha: totales, archivo original, splits y listado de bolsas. */
    public function show(int $id): View
    {
        $m = Manifiesto::with(['guia.booking.cliente', 'estado', 'documentos'])->findOrFail($id);

        return view('aereo.manifiestos.show', [
            'm' => $m, 'bolsas' => $m->bolsas()->orderBy('codigo')->paginate(100), 'splits' => $m->splits()->with('estado')->orderByDesc('id')->get(),
        ]);
    }
}
