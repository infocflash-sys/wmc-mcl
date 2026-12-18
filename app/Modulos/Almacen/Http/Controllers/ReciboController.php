<?php

namespace App\Modulos\Almacen\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use App\Nucleo\Medidas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas de recibos de almacen: lista con filtros, alta, ficha con lineas, agregar linea y cancelar (con motivo). */
class ReciboController extends Controller
{
    /** Lista filtrable por texto (numero, PO, contenedor), cliente, tipo de carga y estado. */
    public function index(Request $peticion): View
    {
        $q = Recibo::with(['cliente', 'estado'])->orderByDesc('recibido_en')->orderByDesc('id');
        if ($peticion->filled('q')) {
            $t = '%' . $peticion->q . '%';
            $q->where(fn ($w) => $w->where('numero', 'like', $t)->orWhere('po_numero', 'like', $t)->orWhere('contenedor_numero', 'like', $t));
        }
        foreach (['cliente_id', 'tipo_carga'] as $campo) {
            $peticion->filled($campo) && $q->where($campo, $peticion->input($campo));
        }
        $peticion->filled('estado') && $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->estado));

        return view('almacen.recibos.index', ['recibos' => $q->paginate(40)->withQueryString(), 'clientes' => Cliente::orderBy('nombre')->get(['id', 'nombre']), 'tipos' => Recibo::TIPOS_CARGA]);
    }

    /** Crea un recibo en estado recibido con numero correlativo. */
    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate([
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'], 'tipo_carga' => ['required', 'in:LOC,BOND'], 'po_numero' => ['nullable', 'string', 'max:80'],
            'consignatario' => ['nullable', 'string', 'max:160'], 'piezas_declaradas' => ['nullable', 'integer', 'min:0'], 'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);
        $r = Recibo::create($d + ['numero' => \App\Modulos\Administracion\Modelos\Numeracion::tomar('alm_recibo'), 'recibido_en' => now(), 'estado_id' => Estado::idDe('alm_recibo', 'recibido')]);

        return redirect()->route('almacen.recibos.show', $r->id)->with('ok', "Recibo {$r->numero} creado.");
    }

    /** Ficha con lineas de embalaje y SKU. */
    public function show(int $id): View
    {
        $r = Recibo::with(['cliente', 'estado'])->findOrFail($id);

        return view('almacen.recibos.show', ['r' => $r, 'lineas' => $r->lineas()->get(), 'skus' => $r->skuLineas()->get(), 'tipos' => Recibo::TIPOS_CARGA]);
    }

    /** Agrega una linea de embalaje; el cbm se calcula de las medidas si no se indica. */
    public function agregarLinea(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate([
            'embalaje' => ['nullable', 'string', 'max:30'], 'cantidad' => ['required', 'integer', 'min:1'], 'largo_cm' => ['nullable', 'numeric', 'min:0'], 'ancho_cm' => ['nullable', 'numeric', 'min:0'],
            'alto_cm' => ['nullable', 'numeric', 'min:0'], 'cbm' => ['nullable', 'numeric', 'min:0'], 'peso_kg' => ['nullable', 'numeric', 'min:0'], 'ubicacion' => ['nullable', 'string', 'max:60'],
            'mercancia_peligrosa' => ['nullable', 'boolean'], 'baterias_litio' => ['nullable', 'boolean'], 'unidad_peso' => ['nullable', 'in:kg,lb'], 'unidad_medida' => ['nullable', 'in:cm,in'],
        ]);
        // Defecto #17: lo tipeado se guarda como original con su unidad y se convierte a kg y cm para calcular.
        $up = $d['unidad_peso'] ?? 'kg';
        $um = $d['unidad_medida'] ?? 'cm';
        $f = fn (string $k) => isset($d[$k]) ? (float) $d[$k] : null;
        $d = array_merge($d, ['peso_original' => $d['peso_kg'] ?? null, 'peso_unidad' => $up, 'peso_kg' => Medidas::aKg($f('peso_kg'), $up), 'largo_original' => $d['largo_cm'] ?? null, 'ancho_original' => $d['ancho_cm'] ?? null,
            'alto_original' => $d['alto_cm'] ?? null, 'medida_unidad' => $um, 'largo_cm' => Medidas::aCm($f('largo_cm'), $um), 'ancho_cm' => Medidas::aCm($f('ancho_cm'), $um), 'alto_cm' => Medidas::aCm($f('alto_cm'), $um)]);
        unset($d['unidad_peso'], $d['unidad_medida']);
        try {
            Recibo::findOrFail($id)->agregarLinea($d + ['mercancia_peligrosa' => $peticion->boolean('mercancia_peligrosa'), 'baterias_litio' => $peticion->boolean('baterias_litio')]);
        } catch (OperacionNoPermitida $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('ok', 'Línea agregada.');
    }

    /** Cancela el recibo (motivo obligatorio; los despachados no se cancelan). */
    public function cancelar(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']]);
        $r = Recibo::findOrFail($id);
        if (! ($r->estaEn("recibido") || $r->estaEn("reservado"))) {
            return back()->with("error", "No se puede cancelar un recibo en estado " . $r->estado->nombre . ".");
        }
        try {
            $r->motivo_cancelacion = $d['motivo'];
            $r->cambiarEstado('cancelado', $d['motivo']);
        } catch (\App\Nucleo\Excepciones\TransicionNoPermitida $e) {
            return back()->with('error', 'No se puede cancelar un recibo en estado ' . $r->estado->nombre . '.');
        }

        return back()->with('ok', 'Recibo cancelado.');
    }
}
