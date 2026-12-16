{{-- Ficha de una orden de retiro: cabecera, lineas (vigentes y anuladas), alta de lineas en borrador, acciones e historial. --}}
@extends('layouts.app')
@php $usuario = auth()->user(); $editable = $retiro->esEditable(); @endphp
@section('titulo', $retiro->numero)

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.retiros.index') }}">Retiros</a> / {{ $retiro->numero }}</div>
    <div class="cabecera">
        <div>
            <h1>{{ $retiro->numero }} <span class="etiqueta {{ $retiro->estado->codigo }}">{{ $retiro->estado->nombre }}</span></h1>
            <div class="sub">{{ $retiro->empresa_transporte ?: 'Sin empresa' }} · retira en {{ $retiro->ubicacion_retiro ?: '—' }} · {{ $retiro->retiro_programado_en?->format('d/m/Y H:i') ?? 'sin fecha' }}</div>
        </div>
        @if($editable && $usuario->tienePermiso('aereo.retiros.modificar'))<div><a class="btn secundario" href="{{ route('aereo.retiros.edit', $retiro->id) }}">Editar</a></div>@endif
    </div>

    @include('componentes.autoria', ['modelo' => $retiro])
    @include('componentes.acciones', ['modelo' => $retiro, 'ruta' => 'aereo.retiros.accion'])

    <div class="grilla g-lateral" style="margin-top:16px">
        <div>
            <div class="tarjeta tabla-wrap">
                <h2>Líneas ({{ $lineas->where('estado.codigo', 'vigente')->count() }} vigentes)</h2>
                <table>
                    <thead><tr><th>Cliente</th><th>AWB</th><th>Pallet</th><th>Piezas</th><th>Peso (kg)</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    @forelse($lineas as $l)
                        <tr class="{{ $l->estaEn('anulada') ? 'anulado' : '' }}">
                            <td>{{ $l->cliente?->nombre ?? $l->cliente_texto ?: '—' }}</td>
                            <td class="mono">{{ $l->awb ?: '—' }}</td><td>{{ $l->pmc ?: '—' }}</td>
                            <td>{{ number_format($l->piezas, 0, ',', '.') }}</td><td>{{ number_format($l->peso_kg, 1, ',', '.') }}</td>
                            <td><span class="etiqueta {{ $l->estado->codigo }}">{{ $l->estado->nombre }}</span></td>
                            <td>
                                @if($editable && $l->estaEn('vigente') && $usuario->tienePermiso('aereo.retiros.cambiar_estado'))
                                    <form method="POST" action="{{ route('aereo.retiros.lineas.anular', [$retiro->id, $l->id]) }}" class="en-linea">
                                        @csrf<input type="text" name="motivo" placeholder="Motivo" required maxlength="255"><button class="btn secundario" type="submit">Anular</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="vacio">La orden todavía no tiene líneas.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            @if($editable && $usuario->tienePermiso('aereo.retiros.modificar'))
                <form method="POST" class="tarjeta" action="{{ route('aereo.retiros.lineas.agregar', $retiro->id) }}">
                    @csrf
                    <h2>Agregar línea</h2>
                    <div class="fila">
                        <div><label>Cliente</label><select name="cliente_id"><option value="">—</option>@foreach($clientes as $cid => $nombre)<option value="{{ $cid }}" @selected(old('cliente_id') == $cid)>{{ $nombre }}</option>@endforeach</select></div>
                        <div>@include('componentes.campo', ['nombre' => 'awb', 'etiqueta' => 'AWB', 'ayuda' => '11 dígitos, con o sin guion', 'attrs' => 'maxlength="24"'])</div>
                    </div>
                    <div class="fila">
                        <div>@include('componentes.campo', ['nombre' => 'pmc', 'etiqueta' => 'Pallet / tipo', 'attrs' => 'maxlength="40"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'piezas', 'etiqueta' => 'Piezas', 'tipo' => 'number', 'valor' => 0, 'requerido' => true, 'attrs' => 'min="0"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'peso_kg', 'etiqueta' => 'Peso (kg)', 'tipo' => 'number', 'valor' => 0, 'requerido' => true, 'attrs' => 'min="0" step="0.001"'])</div>
                    </div>
                    <div class="fila">
                        <div>@include('componentes.campo', ['nombre' => 'aerolinea_texto', 'etiqueta' => 'Aerolínea', 'attrs' => 'maxlength="80"'])</div>
                        <div>@include('componentes.campo', ['nombre' => 'orden_trabajo', 'etiqueta' => 'Orden de trabajo del handler', 'attrs' => 'maxlength="60"'])</div>
                    </div>
                    <p style="margin-top:12px"><button class="btn" type="submit">Agregar</button></p>
                </form>
            @endif
        </div>
        <div>
            <div class="tarjeta">
                <h2>Datos</h2>
                <dl class="datos">
                    <dt>Agente de MCL</dt><dd>{{ $retiro->agente_mcl ?: '—' }}</dd>
                    <dt>Se entrega en</dt><dd>{{ $retiro->ubicacion_entrega ?: '—' }}</dd>
                    <dt>Notas</dt><dd>{{ $retiro->notas ?: '—' }}</dd>
                </dl>
            </div>
            @include('componentes.historial', ['historial' => $historial])
        </div>
    </div>
@endsection
