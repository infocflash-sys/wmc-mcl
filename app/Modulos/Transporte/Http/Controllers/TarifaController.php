<?php

namespace App\Modulos\Transporte\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Transporte\Modelos\Proveedor;
use App\Modulos\Transporte\Modelos\Tarifa;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** PROVEEDORES Y TARIFAS DE TRANSPORTE: una tarifa nueva cierra la vigente del proveedor (queda el historial) y trae sus valores como "clave=valor". */
class TarifaController extends Controller
{
    /** Proveedores con alias y tarifas con sus valores. */
    public function index(): View
    {
        return view('transporte.tarifas.index', ['proveedores' => Proveedor::with(['alias', 'estado'])->orderBy('nombre')->get(), 'tarifas' => Tarifa::with(['proveedor', 'reglas', 'estado'])->orderBy('proveedor_id')->orderByDesc('vigente_desde')->get()]);
    }

    /** Crea una tarifa y cierra (vigente_hasta) la anterior abierta del mismo proveedor, todo o nada. */
    public function store(Request $peticion): RedirectResponse
    {
        $d = $peticion->validate(['proveedor_id' => ['required', 'exists:trp_proveedores,id'], 'modo' => ['required', 'in:semanal,viaje'], 'vigente_desde' => ['required', 'date'], 'reglas' => ['required', 'string'], 'nota' => ['nullable', 'max:255']]);
        $reglas = collect(preg_split('/\R/', trim($d['reglas'])))->filter()->mapWithKeys(function ($r) {
            [$k, $v] = array_pad(array_map('trim', explode('=', $r, 2)), 2, null);

            return is_numeric(str_replace(',', '.', (string) $v)) && $k ? [mb_substr($k, 0, 40) => (float) str_replace(',', '.', $v)] : [];
        });
        if ($reglas->isEmpty()) {
            return back()->withInput()->with('error', 'Cargá al menos un valor como clave=valor (por ejemplo bup=35).');
        }
        DB::transaction(function () use ($d, $reglas) {
            Tarifa::where('proveedor_id', $d['proveedor_id'])->whereNull('vigente_hasta')->get()->each(fn ($t) => $t->update(['vigente_hasta' => \Carbon\Carbon::parse($d['vigente_desde'])->subDay()->toDateString()]));
            $prov = Proveedor::findOrFail($d['proveedor_id']);
            $t = Tarifa::create(['proveedor_id' => $prov->id, 'codigo' => $prov->codigo . '-' . $d['vigente_desde'], 'modo' => $d['modo'], 'vigente_desde' => $d['vigente_desde'], 'nota' => $d['nota'] ?? null, 'estado_id' => Estado::idDe('trp_tarifa', 'activa')]);
            $reglas->each(fn ($v, $k) => $t->reglas()->create(['clave' => $k, 'valor' => $v, 'estado_id' => Estado::idDe('trp_tarifa_regla', 'activa')]));
        });

        return back()->with('ok', 'Tarifa cargada; la anterior del proveedor quedó cerrada.');
    }
}
