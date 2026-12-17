{{-- Almacen: lista de liquidaciones de almacen o de servicios de bodega, con armado desde un despacho u orden. --}}
@extends('layouts.app')
@php $genera = auth()->user()->tienePermiso('almacen.liquidaciones.generar'); $c = $bodega ? 'bodega' : 'almacen'; @endphp
@section('titulo', 'Liquidaciones de ' . ($bodega ? 'bodega' : 'almacén'))

@section('contenido')
    <div class="cabecera"><div><h1>Liquidaciones de {{ $bodega ? 'servicios de bodega' : 'almacén' }}</h1>
        <div class="sub">Agrupan los cargos pendientes de un despacho u orden.@if($bodega) Por cobrar: USD {{ number_format((float) $porCobrar, 2, ',', '.') }}.@endif La factura legal queda para cuando exista la conexión fiscal.</div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    <div class="tarjeta fila"><a class="boton {{ $bodega ? 'secundario' : '' }}" href="{{ route('almacen.liquidaciones.index') }}">Almacén</a><a class="boton {{ $bodega ? '' : 'secundario' }}" href="{{ route('almacen.liquidaciones.index', ['circuito' => 'bodega']) }}">Servicios de bodega</a></div>
    @if($genera)
        <form method="POST" action="{{ route('almacen.liquidaciones.generar') }}" class="tarjeta fila">@csrf<input type="hidden" name="circuito" value="{{ $c }}">
            <div><label>ID del {{ $bodega ? 'orden de servicio' : 'despacho' }}</label><input type="number" name="referencia" required></div>
            <div><label>Plazo de pago (días)</label><input type="number" name="plazo_dias" min="0" max="180"></div><div><button class="boton">Generar liquidación</button></div></form>
    @endif
    <form method="GET" class="tarjeta fila"><input type="hidden" name="circuito" value="{{ $c }}"><div><label>Número</label><input name="q" value="{{ request('q') }}"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach(['borrador', 'emitida', 'pagada', 'anulada'] as $e)@continue(! $bodega && $e === 'pagada')<option @selected(request('estado') === $e)>{{ $e }}</option>@endforeach</select></div><div><button class="boton">Filtrar</button></div></form>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Número</th><th>Cliente</th><th>Total USD</th><th>Emitida</th><th>Estado</th></tr></thead><tbody>
        @forelse($liquidaciones as $l)
            <tr class="{{ $l->estaEn('anulada') ? 'anulado' : '' }}"><td><a href="{{ route('almacen.liquidaciones.show', [$c, $l->id]) }}">{{ $l->numero }}</a></td><td>{{ $l->cliente->nombre }}</td><td>{{ number_format((float) $l->total, 2, ',', '.') }}</td><td>{{ $l->emitida_el }}</td><td>{{ $l->estado->nombre }}</td></tr>
        @empty<tr><td colspan="5">No hay liquidaciones.</td></tr>@endforelse
    </tbody></table>{{ $liquidaciones->links() }}</div>
@endsection
