<?php

namespace App\Modulos\Aereo\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modulos\Aereo\Modelos\ClienteConfigAereo;
use App\Modulos\Aereo\Modelos\TipoBooking;
use App\Modulos\Maestros\Modelos\Cliente;
use App\Nucleo\Estados\Estado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Configuracion del cliente para el aereo (tipo de booking habitual, screening, transporte, pedido de retiro). */
class ClienteConfigAereoController extends Controller
{
    /**
     * Muestra la configuracion aerea del cliente; si todavia no existe, el formulario parte de los
     * valores por defecto.
     */
    public function edit(int $id): View
    {
        $cliente = Cliente::findOrFail($id);
        $config = ClienteConfigAereo::where('cliente_id', $id)->first() ?? new ClienteConfigAereo(['cliente_id' => $id, 'modo_screening' => 'ninguno']);
        $tipos = TipoBooking::conEstado('activo')->orderBy('nombre')->get();

        return view('aereo.clientes.config', compact('cliente', 'config', 'tipos'));
    }

    /** Crea o actualiza la configuracion aerea del cliente (una fila por cliente). */
    public function update(Request $peticion, int $id): RedirectResponse
    {
        Cliente::findOrFail($id);
        $datos = $peticion->validate([
            'tipo_booking_defecto_id' => ['nullable', 'integer', Rule::exists('aereo_tipos_booking', 'id')],
            'modo_screening' => ['required', Rule::in(array_keys(ClienteConfigAereo::MODOS_SCREENING))],
        ]);
        $datos['transporte_habilitado'] = $peticion->boolean('transporte_habilitado');
        $datos['solo_pedido_retiro'] = $peticion->boolean('solo_pedido_retiro');

        $config = ClienteConfigAereo::firstOrNew(['cliente_id' => $id]);
        $config->fill($datos);
        if (! $config->exists) {
            $config->estado_id = Estado::idDe('cliente_config_aereo', 'activo');
        }
        $config->save();

        return back()->with('ok', 'Configuración aérea del cliente guardada.');
    }
}
