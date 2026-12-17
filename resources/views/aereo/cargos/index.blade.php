{{-- Cargos (liquidacion previa): lo que se cobrara por cada guia despachada, por cliente y vuelo, con los ajustes que permite la referencia. --}}
@extends('layouts.app')
@php $u = auth()->user(); $puede = $u->tienePermiso('aereo.cargos.descartar'); $ajusta = $u->tienePermiso('aereo.cargos.ajustar'); @endphp
@section('titulo', 'Cargos')

@section('contenido')
    <div class="cabecera"><div><h1>Cargos pendientes de facturar</h1><div class="sub">Nacen solos al despachar una guía (con las reglas de la plataforma de referencia). La factura (vuelo + cliente) llega con el módulo de facturación.</div></div></div>
    <div class="grilla">
        @foreach(['pendiente' => 'Pendientes', 'facturado' => 'Facturados', 'descartado' => 'Descartados'] as $k => $t)
            <div class="tarjeta"><h2>{{ $t }}</h2><div class="sub">{{ $totales[$k]->n ?? 0 }} cargos · USD {{ number_format($totales[$k]->t ?? 0, 2, ',', '.') }}</div></div>
        @endforeach
    </div>
    @include('aereo.cargos.herramientas')
    <form method="GET" class="tarjeta fila">
        <div><label>Cliente</label><select name="cliente_id"><option value="">Todos</option>@foreach($clientes as $c)<option value="{{ $c->id }}" @selected(request('cliente_id') == $c->id)>{{ $c->nombre }}</option>@endforeach</select></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach(['pendiente', 'facturado', 'descartado'] as $e)<option @selected(request('estado') === $e)>{{ $e }}</option>@endforeach</select></div>
        <div><label>Vuelo</label><input name="vuelo" value="{{ request('vuelo') }}"></div>
        <div><button class="boton">Filtrar</button></div>
    </form>
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Despacho</th><th>Cliente</th><th>Vuelo</th><th>AWB</th><th>Cargo</th><th>Cantidad</th><th>Tarifa</th><th>Monto</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @forelse($cargos as $c)
                <tr class="{{ $c->estaEn('descartado') ? 'anulado' : '' }}">
                    <td>{{ $c->despachado_en->format('d/m/Y H:i') }}</td><td>{{ $c->cliente->nombre }}</td><td>{{ $c->vuelo?->numero_vuelo ?? $c->referencia }}</td><td>{{ $c->guia?->awb_normalizado }}</td>
                    <td>{{ $c->nombre_cargo ?: $c->concepto->nombre }}@if($c->componentes)<div class="sub">{{ $c->componentes }}</div>@endif @if($c->origen !== 'auto' && $c->origen !== 'historico')<span class="etiqueta">{{ $c->origen }}</span>@endif</td>
                    <td>{{ number_format($c->cantidad, 3, ',', '.') }} {{ $c->unidad }}</td>
                    <td>{{ number_format($c->tarifa, 4, ',', '.') }}@if($c->tarifa_original)<div class="sub" title="{{ $c->ajuste_motivo }}">ajustada (era {{ number_format($c->tarifa_original, 4, ',', '.') }})</div>@endif</td>
                    <td>{{ number_format($c->monto, 2, ',', '.') }}{{ $c->minimo_aplicado ? ' (mínimo)' : '' }}{{ $c->minimo_exonerado ? ' (mínimo exonerado)' : '' }}</td><td>{{ $c->estado->nombre }}</td>
                    <td>@if($c->estaEn('pendiente'))
                        @if($puede)<form method="POST" action="{{ route('aereo.cargos.descartar', $c->id) }}" class="en-linea">@csrf<input name="motivo" placeholder="Motivo" required minlength="5"><button class="boton secundario">Descartar</button></form>@endif
                        @if($ajusta)<form method="POST" action="{{ route('aereo.cargos.ajustar', $c->id) }}" class="en-linea">@csrf<input name="tarifa" type="number" step="0.0001" min="0" placeholder="Tarifa" required><input name="motivo" placeholder="Motivo" required minlength="5"><button class="boton secundario">Ajustar</button></form>
                            @if($c->minimo_aplicado)<form method="POST" action="{{ route('aereo.cargos.exonerar', $c->id) }}" class="en-linea">@csrf<input name="motivo" placeholder="Motivo" required minlength="5"><button class="boton secundario">Exonerar mínimo</button></form>@endif @endif
                    @endif</td>
                </tr>
            @empty
                <tr><td colspan="10">No hay cargos.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $cargos->links() }}
    </div>
@endsection
