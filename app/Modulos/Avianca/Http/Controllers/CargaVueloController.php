<?php

namespace App\Modulos\Avianca\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Avianca\Modelos\AviGuia;
use App\Modulos\Avianca\Modelos\AviVuelo;
use App\Modulos\Avianca\Modelos\PalletTag;
use App\Modulos\Avianca\Modelos\PalletTagLinea;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * CARGA DE UN VUELO DE HANDLING: guias (AWB) y etiquetas de pallet con sus lineas. Retirar una guia o marcar una etiqueta como duplicada
 * se hace cambiando de estado con motivo (nada se borra). Solo se carga en vuelos abiertos.
 */
class CargaVueloController extends Controller
{
    /** Agrega una guia al vuelo abierto. */
    public function guia(Request $peticion, int $id): RedirectResponse
    {
        $vuelo = $this->abierto($id);
        $d = $peticion->validate(['awb_numero' => ['required', 'regex:/^\d{3}-\d{7,8}$/'], 'piezas' => ['nullable', 'integer', 'min:0'], 'peso_bruto_kg' => ['required', 'numeric', 'min:0'],
            'peso_cobrable_kg' => ['nullable', 'numeric', 'min:0'], 'agente' => ['nullable', 'max:120'], 'consignatario' => ['nullable', 'max:120']]);
        if (AviGuia::where('vuelo_id', $vuelo->id)->where('awb_numero', $d['awb_numero'])->whereHas('estado', fn ($e) => $e->where('codigo', 'activa'))->exists()) {
            return back()->with('error', 'Esa guía ya está en el vuelo.');
        }
        AviGuia::create($d + ['vuelo_id' => $vuelo->id, 'estado_id' => Estado::idDe('avi_guia', 'activa')]);

        return back()->with('ok', 'Guía agregada.');
    }

    /** Retira una guia del vuelo (queda "retirada" con su motivo). */
    public function retirarGuia(Request $peticion, int $id, int $guia): RedirectResponse
    {
        $this->abierto($id);
        $motivo = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']])['motivo'];
        $g = AviGuia::where('vuelo_id', $id)->findOrFail($guia);
        $g->cambiarEstado('retirada', $motivo);
        $g->update(['motivo_retiro' => $motivo]);

        return back()->with('ok', 'Guía retirada.');
    }

    /** Alta de una etiqueta de pallet. Las lineas se escriben una por renglon: "AWB piezas kilos". */
    public function pallet(Request $peticion, int $id): RedirectResponse
    {
        $vuelo = $this->abierto($id);
        $d = $peticion->validate(['pallet_numero' => ['required', 'max:30'], 'destino' => ['nullable', 'alpha', 'size:3'], 'fecha' => ['nullable', 'date'], 'lineas' => ['required', 'string']]);
        $lineas = [];
        foreach (preg_split('/\R/', trim($d['lineas'])) as $n => $renglon) {
            if (! preg_match('/^(\d{3}-\d{7,8})[\s,;]+(\d+)[\s,;]+(\d+(?:[.,]\d+)?)$/', trim($renglon), $m)) {
                return back()->withInput()->with('error', 'Renglón ' . ($n + 1) . ' inválido: usar "AWB piezas kilos", por ejemplo 729-95664446 52 1189,9.');
            }
            $lineas[] = [$m[1], (int) $m[2], (float) str_replace(',', '.', $m[3])];
        }
        DB::transaction(function () use ($vuelo, $d, $lineas) {
            $t = PalletTag::create(['vuelo_id' => $vuelo->id, 'pallet_numero' => $d['pallet_numero'], 'destino' => isset($d['destino']) ? strtoupper($d['destino']) : null, 'fecha' => $d['fecha'] ?? null,
                'piezas_total' => array_sum(array_column($lineas, 1)), 'peso_total_kg' => array_sum(array_column($lineas, 2)), 'estado_id' => Estado::idDe('avi_pallet_tag', 'activo')]);
            foreach ($lineas as [$awb, $piezas, $kg]) {
                PalletTagLinea::create(['pallet_tag_id' => $t->id, 'awb_numero' => $awb, 'piezas' => $piezas, 'peso_kg' => $kg, 'estado_id' => Estado::idDe('avi_pallet_linea', 'vigente')]);
            }
        });

        return back()->with('ok', 'Etiqueta cargada.');
    }

    /** Marca una etiqueta como duplicada (mala lectura repetida) o la vuelve a activar; con motivo. */
    public function duplicado(Request $peticion, int $id, int $tag): RedirectResponse
    {
        $this->abierto($id);
        $motivo = $peticion->validate(['motivo' => ['required', 'string', 'min:5', 'max:255']])['motivo'];
        $t = PalletTag::where('vuelo_id', $id)->findOrFail($tag);
        $t->cambiarEstado($t->estaEn('activo') ? 'duplicado' : 'activo', $motivo);

        return back()->with('ok', 'Etiqueta actualizada.');
    }

    /** Vuelo abierto o error: no se carga nada en uno despachado o cancelado. */
    private function abierto(int $id): AviVuelo
    {
        $v = AviVuelo::findOrFail($id);
        abort_unless($v->estaEn('abierto'), 422, 'El vuelo no está abierto: reabrirlo (con motivo) para cargarle datos.');

        return $v;
    }
}
