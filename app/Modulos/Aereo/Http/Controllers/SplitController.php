<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Modulos\Aereo\Modelos\Manifiesto;
use App\Modulos\Aereo\Modelos\Split;
use App\Nucleo\Estados\Estado;
use App\Nucleo\Excepciones\OperacionNoPermitida;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantallas del split: abrir sobre un manifiesto vigente, escanear bolsas, retirar con motivo, cerrar/reabrir e informe. */
class SplitController extends ControladorAereo
{
    protected function encontrar(int $id): Model
    {
        return Split::findOrFail($id);
    }

    protected function rutaFicha(Model $modelo): string
    {
        return route('aereo.splits.show', $modelo->id);
    }

    /** Listado de splits con filtro por estado y busqueda por AWB. */
    public function index(Request $peticion): View
    {
        $f = $peticion->validate(['q' => ['nullable', 'string', 'max:30'], 'estado' => ['nullable', 'string', 'max:20']]);
        $consulta = Split::with(['guia', 'estado'])->orderByDesc('id');
        if (! empty($f['q'])) {
            $digitos = preg_replace('/\D/', '', $f['q']);
            $consulta->whereHas('guia', fn ($g) => $g->where('awb_normalizado', 'like', '%' . ($digitos ?: $f['q']) . '%'));
        }
        if (! empty($f['estado'])) {
            $consulta->conEstado($f['estado']);
        }

        return view('aereo.splits.index', ['splits' => $consulta->paginate(30)->withQueryString(), 'filtros' => $f, 'estados' => $this->estadosDe('split')]);
    }

    /** Abre un split sobre un manifiesto VIGENTE (no se controla contra versiones reemplazadas). */
    public function store(Request $peticion): RedirectResponse
    {
        $m = Manifiesto::findOrFail((int) $peticion->validate(['manifiesto_id' => ['required', 'integer']])['manifiesto_id']);
        if (! $m->estaEn('vigente')) {
            return back()->with('error', 'Solo se abre un split sobre el manifiesto vigente de la guía.');
        }
        $split = new Split([
            'guia_id' => $m->guia_id, 'manifiesto_id' => $m->id, 'esperadas' => $m->total_bolsas, 'agente' => $peticion->user()->name,
            'usuario_id' => $peticion->user()->id, 'iniciado_en' => now(),
        ]);
        $split->estado_id = Estado::idDe('split', 'abierto');
        $split->save();

        return redirect()->route('aereo.splits.show', $split->id)->with('ok', 'Split abierto: escanee las bolsas.');
    }

    /** Pantalla de trabajo: caja de escaneo, resumen, faltantes y ultimas lecturas. */
    public function show(int $id): View
    {
        $s = Split::with(['guia.booking.cliente', 'manifiesto', 'estado'])->findOrFail($id);

        return view('aereo.splits.show', ['s' => $s, 'r' => $s->resumen(), 'lecturas' => $s->escaneos()->with('estado')->orderByDesc('id')->limit(100)->get(), 'historial' => $s->historialEstados()->with(['estadoNuevo', 'estadoAnterior'])->get()]);
    }

    /** Registra una lectura (camara/lector o tipeada a mano) y avisa el resultado. */
    public function escanear(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['codigo' => ['required', 'string', 'max:80'], 'fuente' => ['nullable', 'in:camara,manual']]);
        try {
            $res = Split::findOrFail($id)->escanear($d['codigo'], $d['fuente'] ?? 'camara', $peticion->user()->name);
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }
        $texto = ['ok' => 'OK: bolsa registrada.', 'duplicado' => 'DUPLICADA: esa bolsa ya fue leída.', 'no_encontrado' => 'NO ENCONTRADA: la bolsa no pertenece al manifiesto.'][$res];

        return redirect()->route('aereo.splits.show', $id)->with($res === 'ok' ? 'ok' : 'error', strtoupper(trim($d['codigo'])) . ' — ' . $texto);
    }

    /** Retira a mano una bolsa leida (con motivo). */
    public function retirar(Request $peticion, int $id): RedirectResponse
    {
        $d = $peticion->validate(['codigo' => ['required', 'string', 'max:80'], 'motivo' => ['required', 'string', 'max:255']]);
        try {
            Split::findOrFail($id)->retirar($d['codigo'], $d['motivo'], $peticion->user()->name);
        } catch (OperacionNoPermitida $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('aereo.splits.show', $id)->with('ok', 'Bolsa retirada del conteo.');
    }

    /** Informe imprimible: esperadas contra leidas, faltantes, duplicadas y rechazadas. */
    public function informe(int $id): View
    {
        $s = Split::with(['guia.booking.cliente', 'manifiesto', 'estado'])->findOrFail($id);

        return view('aereo.splits.informe', ['s' => $s, 'r' => $s->resumen(), 'lecturas' => $s->escaneos()->whereIn('resultado', ['duplicado', 'no_encontrado', 'retirado'])->orderBy('id')->get()]);
    }
}
