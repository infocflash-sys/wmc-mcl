{{-- Cargos (liquidacion previa): lo que se cobrara por cada guia despachada, por cliente y vuelo. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('aereo.cargos.descartar'); @endphp
@section('titulo', 'Cargos')

@section('contenido')
    <div class="cabecera"><div><h1>Cargos pendientes de facturar</h1><div class="sub">Nacen solos al despachar una guía de un cliente con cargos automáticos. La factura (vuelo + cliente) llega con el módulo de facturación.</div></div></div>
    <div class="grilla">
        @foreach(['pendiente' => 'Pendientes', 'facturado' => 'Facturados', 'descartado' => 'Descartados'] as $k => $t)
            <div class="tarjeta"><h2>{{ $t }}</h2><div class="sub">{{ $totales[$k]->n ?? 0 }} cargos · USD {{ number_format($totales[$k]->t ?? 0, 2, ',', '.') }}</div></div>
        @endforeach
    </div>
    <form method="GET" class="tarjeta fila">
        <div><label>Cliente</label><select name="cliente_id"><option value="">Todos</option>@foreach($clientes as $c)<option value="{{ $c->id }}" @selected(request('cliente_id') == $c->id)>{{ $c->nombre }}</option>@endforeach</select></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach(['pendiente', 'facturado', 'descartado'] as $e)<option @selected(request('estado') === $e)>{{ $e }}</option>@endforeach</select></div>
        <div><label>Vuelo</label><input name="vuelo" value="{{ request('vuelo') }}"></div>
        <div><button class="boton">Filtrar</button></div>
    </form>
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Despacho</th><th>Cliente</th><th>Vuelo</th><th>AWB</th><th>Concepto</th><th>Cantidad</th><th>Tarifa</th><th>Monto</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @forelse($cargos as $c)
                <tr class="{{ $c->estaEn('descartado') ? 'anulado' : '' }}">
                    <td>{{ $c->despachado_en->format('d/m/Y H:i') }}</td><td>{{ $c->cliente->nombre }}</td><td>{{ $c->vuelo->numero_vuelo }}</td><td>{{ $c->guia->awb_normalizado }}</td>
                    <td>{{ $c->concepto->nombre }}</td><td>{{ number_format($c->cantidad, 3, ',', '.') }} {{ $c->unidad }}</td><td>{{ number_format($c->tarifa, 4, ',', '.') }}</td>
                    <td>{{ number_format($c->monto, 2, ',', '.') }}{{ $c->minimo_aplicado ? ' (mínimo)' : '' }}</td><td>{{ $c->estado->nombre }}</td>
                    <td>@if($puede && $c->estaEn('pendiente'))<form method="POST" action="{{ route('aereo.cargos.descartar', $c->id) }}" class="en-linea">@csrf<input name="motivo" placeholder="Motivo" required minlength="5"><button class="boton secundario">Descartar</button></form>@endif</td>
                </tr>
            @empty
                <tr><td colspan="10">No hay cargos.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $cargos->links() }}
    </div>
@endsection
