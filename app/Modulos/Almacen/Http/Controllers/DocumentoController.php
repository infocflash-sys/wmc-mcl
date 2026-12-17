<?php

namespace App\Modulos\Almacen\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Almacen\Modelos\Documento;
use App\Modulos\Almacen\Modelos\DocumentoArchivo;
use App\Modulos\Almacen\Modelos\DocumentoComentario;
use App\Modulos\Almacen\Modelos\DocumentoControl;
use App\Modulos\Almacen\Modelos\Recibo;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Checklist documental de almacen: lista con avance, alta desde un recibo, marcar documentos, adjuntar archivos, comentar y archivar. */
class DocumentoController extends Controller
{
    /** Lista filtrable por texto (WR, PO, proveedor), cliente y estado, con el avance de documentos presentes. */
    public function index(Request $peticion): View
    {
        $q = Documento::with(['cliente', 'estado'])->withCount([
            'controles as presentes' => fn ($c) => $c->whereHas('estado', fn ($e) => $e->where('codigo', 'presente')),
            'controles as pendientes' => fn ($c) => $c->whereHas('estado', fn ($e) => $e->where('codigo', 'pendiente')),
        ])->orderByDesc('id');
        if ($peticion->filled('q')) {
            $t = '%' . $peticion->q . '%';
            $q->where(fn ($w) => $w->where('wr_numero', 'like', $t)->orWhere('po_numero', 'like', $t)->orWhere('proveedor', 'like', $t));
        }
        $peticion->filled('cliente_id') && $q->where('cliente_id', $peticion->cliente_id);
        $q->whereHas('estado', fn ($e) => $e->where('codigo', $peticion->input('estado', 'activo')));

        return view('almacen.documentos.index', ['documentos' => $q->paginate(40)->withQueryString(), 'clientes' => Cliente::orderBy('nombre')->get(['id', 'nombre'])]);
    }

    /** Crea el checklist de un recibo (o suelto con cliente y PO) con todos los controles pendientes. */
    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate(['recibo_id' => ['nullable', 'integer', 'exists:alm_recibos,id'], 'cliente_id' => ['required_without:recibo_id', 'nullable', 'integer', 'exists:clientes,id'], 'po_numero' => ['nullable', 'string', 'max:80'], 'proveedor' => ['nullable', 'string', 'max:160']]);
        $r = isset($d['recibo_id']) ? Recibo::findOrFail($d['recibo_id']) : null;
        $doc = Documento::create([
            'cliente_id' => $r?->cliente_id ?? $d['cliente_id'], 'recibo_id' => $r?->id, 'wr_numero' => $r?->numero, 'po_numero' => $d['po_numero'] ?? $r?->po_numero, 'proveedor' => $d['proveedor'] ?? null,
            'tipo_carga' => $r?->tipo_carga, 'ultimo_modificado_por' => $peticion->user()->email, 'ultimo_modificado_en' => now(), 'estado_id' => Estado::idDe('alm_documento', 'activo'),
        ]);
        $doc->crearControles();

        return redirect()->route('almacen.documentos.show', $doc->id)->with('ok', 'Checklist creado.');
    }

    /** Ficha con controles, archivos y comentarios. */
    public function show(int $id): View
    {
        $doc = Documento::with(['cliente', 'estado', 'archivos', 'comentarios'])->findOrFail($id);

        return view('almacen.documentos.show', ['d' => $doc, 'controles' => $doc->controles()->with(['tipo', 'estado'])->get()]);
    }

    /** Cambia un control a pendiente, presente o no aplica. */
    public function marcar(Request $peticion, int $id, int $control): RedirectResponse
    {
        $doc = Documento::findOrFail($id);
        $d = $peticion->validate(['resultado' => ['required', 'in:pendiente,presente,no_aplica']]);
        DocumentoControl::where('documento_id', $doc->id)->findOrFail($control)->cambiarEstado($d['resultado']);
        $this->tocar($doc, $peticion);

        return back()->with('ok', 'Documento actualizado.');
    }

    /** Adjunta un archivo (se guarda en el disco privado, no se publica). */
    public function adjuntar(Request $peticion, int $id): RedirectResponse
    {
        $doc = Documento::findOrFail($id);
        $peticion->validate(['archivo' => ['required', 'file', 'max:15360', 'mimes:pdf,jpg,jpeg,png,xls,xlsx,doc,docx,csv']]);
        $f = $peticion->file('archivo');
        DocumentoArchivo::create(['documento_id' => $doc->id, 'nombre' => substr($f->getClientOriginalName(), 0, 200), 'ruta' => $f->store("almacen/documentos/{$doc->id}", 'local'), 'subido_por' => $peticion->user()->email, 'subido_en' => now(), 'estado_id' => Estado::idDe('alm_documento_archivo', 'activo')]);
        $this->tocar($doc, $peticion);

        return back()->with('ok', 'Archivo adjuntado.');
    }

    /** Agrega un comentario. */
    public function comentar(Request $peticion, int $id): RedirectResponse
    {
        $doc = Documento::findOrFail($id);
        $d = $peticion->validate(['texto' => ['required', 'string', 'max:1000']]);
        DocumentoComentario::create(['documento_id' => $doc->id, 'texto' => $d['texto'], 'autor' => $peticion->user()->email, 'comentado_en' => now(), 'estado_id' => Estado::idDe('alm_documento_comentario', 'activo')]);
        $this->tocar($doc, $peticion);

        return back()->with('ok', 'Comentario agregado.');
    }

    /** Quita un archivo o un comentario (queda registrado como quitado, con motivo). */
    public function quitar(Request $peticion, int $id, string $tipo, int $item): RedirectResponse
    {
        abort_unless(in_array($tipo, ['archivo', 'comentario'], true), 404);
        $doc = Documento::findOrFail($id);
        $d = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']]);
        $modelo = $tipo === 'archivo' ? DocumentoArchivo::class : DocumentoComentario::class;
        $fila = $modelo::where('documento_id', $doc->id)->findOrFail($item);
        $fila->forceFill(['motivo_quitado' => $d['motivo']])->save();
        $fila->cambiarEstado('quitado', $d['motivo']);
        $this->tocar($doc, $peticion);

        return back()->with('ok', ucfirst($tipo) . ' quitado.');
    }

    /** Archiva el checklist con motivo. */
    public function archivar(Request $peticion, int $id): RedirectResponse
    {
        $doc = Documento::findOrFail($id);
        $d = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']]);
        $doc->forceFill(['archivado_en' => now(), 'motivo_archivo' => $d['motivo']])->save();
        $doc->cambiarEstado('archivado', $d['motivo']);

        return redirect()->route('almacen.documentos.index')->with('ok', 'Checklist archivado.');
    }

    /** Anota quien toco el checklist y cuando. */
    private function tocar(Documento $doc, Request $peticion): void
    {
        $doc->forceFill(['ultimo_modificado_por' => $peticion->user()->email, 'ultimo_modificado_en' => now()])->save();
    }
}
