<?php

namespace App\Modulos\Almacen\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Almacen\Modelos\Alerta;
use App\Modulos\Almacen\Modelos\AlertaCorrida;
use App\Modulos\Almacen\Modelos\AlertaRegla;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ALERTAS DE ALMACENAJE: consulta del registro de avisos enviados por recibo, las reglas (tramos de dias por tipo de carga) y las
 * corridas del proceso. Las reglas se pueden cambiar con permiso propio (queda auditado). El envio automatico no esta
 * activo: depende de la integracion de correo y de confirmar desde que fecha cuenta MCL los dias (ver la pantalla).
 */
class AlertaController extends Controller
{
    /** Pantalla unica: filtros del registro, reglas y ultimas corridas. */
    public function index(Request $peticion): View
    {
        $q = Alerta::with(['recibo', 'cliente'])->orderByDesc('ultimo_envio_en');
        $peticion->filled('cliente') && $q->whereHas('cliente', fn ($c) => $c->where('nombre', 'like', '%' . $peticion->cliente . '%'));
        $peticion->filled('pais') && $q->where('pais', $peticion->pais);
        $peticion->filled('tramo') && $q->whereRaw('find_in_set(?, tramos_enviados)', [(int) $peticion->tramo]);
        $peticion->filled('q') && $q->where(fn ($w) => $w->where('po_numero', 'like', '%' . $peticion->q . '%')->orWhereHas('recibo', fn ($r) => $r->where('numero', 'like', '%' . $peticion->q . '%')));

        return view('almacen.alertas.index', [
            'alertas' => $q->paginate(40)->withQueryString(), 'reglas' => AlertaRegla::with(['cliente', 'estado'])->orderByRaw('cliente_id is not null')->get(),
            'corridas' => AlertaCorrida::with('estado')->orderByDesc('solicitada_en')->limit(20)->get(),
        ]);
    }

    /** Cambia una regla (tramos y habilitacion). Los tramos son numeros de dias separados por coma. */
    public function regla(Request $peticion, int $id): RedirectResponse
    {
        $regla = AlertaRegla::findOrFail($id);
        $d = $peticion->validate([
            'dias_bond' => ['nullable', 'regex:/^\d{1,3}(,\d{1,3})*$/'], 'dias_loc' => ['nullable', 'regex:/^\d{1,3}(,\d{1,3})*$/'],
            'hora_envio' => ['nullable', 'integer', 'between:0,23'],
        ]);
        $regla->fill($d + ['habilitada' => $peticion->boolean('habilitada'), 'modo_prueba' => $peticion->boolean('modo_prueba')])->save();

        return back()->with('ok', 'Regla actualizada.');
    }
}
