{{-- Despachos en contenedor: lista y reserva con los recibos disponibles. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('almacen.despachos.crear'); @endphp
@section('titulo', 'Despachos en contenedor')

@section('contenido')
    <div class="cabecera"><div><h1>Despachos en contenedor</h1><div class="sub">La carga de varios recibos sale de la bodega en un contenedor con su booking de la naviera.</div></div></div>
    <form method="GET" class="tarjeta fila"><div><label>Booking o contenedor</label><input name="q" value="{{ request('q') }}"></div><div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach(['reservado', 'salido', 'cancelado'] as $e)<option @selected(request('estado') === $e)>{{ $e }}</option>@endforeach</select></div><div><button class="boton">Filtrar</button></div></form>
    @if($puede)
        <form method="POST" action="{{ route('almacen.despachos.store') }}" class="tarjeta">
            @csrf<h2>Reservar despacho</h2>
            <div class="fila">
                <div><label>Booking</label><input name="booking_numero" required maxlength="40"></div>
                <div><label>Tamaño</label><select name="contenedor_tamano"><option value="">—</option>@foreach(['20', '40', '40HC', 'LCL'] as $t)<option>{{ $t }}</option>@endforeach</select></div>
                <div><label>Naviera</label><input name="naviera" maxlength="60"></div>
                <div><label>Transporte</label><input name="empresa" maxlength="120"></div>
                <div><label>Programado</label><input type="datetime-local" name="programado_en"></div>
                <div><label><input type="checkbox" name="drayage" value="1"> Drayage</label></div>
            </div>
            <label>Recibos disponibles (estado recibido)</label>
            <div class="tabla-wrap" style="max-height:220px;overflow:auto">@foreach($disponibles as $r)<div><label><input type="checkbox" name="recibos[]" value="{{ $r->id }}"> {{ $r->numero }} · {{ $r->cliente->nombre }} · PO {{ $r->po_numero }} · {{ number_format($r->total_cbm, 2, ',', '.') }} CBM · {{ number_format($r->total_peso_kg, 0, ',', '.') }} kg</label></div>@endforeach</div>
            <button class="boton">Reservar</button>
        </form>
    @endif
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Booking</th><th>Contenedor</th><th>Naviera</th><th>Transporte</th><th>Recibos</th><th>CBM</th><th>Kg</th><th>Estado</th></tr></thead>
            <tbody>@forelse($despachos as $d)<tr class="{{ $d->estaEn('cancelado') ? 'anulado' : '' }}"><td><a href="{{ route('almacen.despachos.show', $d->id) }}">{{ $d->booking_numero }}</a></td><td>{{ $d->contenedor_numero ?: '—' }}</td><td>{{ $d->naviera }}</td><td>{{ $d->empresa?->nombre }}</td><td>{{ $d->recibos_count }}</td><td>{{ number_format($d->total_cbm, 2, ',', '.') }}</td><td>{{ number_format($d->total_peso_kg, 0, ',', '.') }}</td><td>{{ $d->estado->nombre }}</td></tr>@empty<tr><td colspan="8">No hay despachos.</td></tr>@endforelse</tbody>
        </table>
        {{ $despachos->links() }}
    </div>
@endsection
