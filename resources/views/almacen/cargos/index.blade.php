{{-- Almacen: cargos de almacen y de servicios de bodega, con filtros, alta manual y anulacion. --}}
@extends('layouts.app')
@php $u = auth()->user(); $crea = $u->tienePermiso('almacen.cargos.crear'); $anula = $u->tienePermiso('almacen.cargos.anular'); $c = $bodega ? 'bodega' : 'almacen'; @endphp
@section('titulo', 'Cargos de ' . ($bodega ? 'bodega' : 'almacén'))

@section('contenido')
    <div class="cabecera"><div><h1>Cargos de {{ $bodega ? 'servicios de bodega' : 'almacén' }}</h1><div class="sub">Lo que se cobra por cada recibo, despacho u orden de servicio. Pendientes: USD {{ number_format((float) $pendiente, 2, ',', '.') }}.</div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    <div class="tarjeta fila"><a class="boton {{ $bodega ? 'secundario' : '' }}" href="{{ route('almacen.cargos.index') }}">Almacén</a><a class="boton {{ $bodega ? '' : 'secundario' }}" href="{{ route('almacen.cargos.index', ['circuito' => 'bodega']) }}">Servicios de bodega</a></div>
    <form method="GET" class="tarjeta fila"><input type="hidden" name="circuito" value="{{ $c }}"><div><label>Cliente</label><input name="cliente" value="{{ request('cliente') }}"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach(($bodega ? ['pendiente', 'liquidado', 'pagado', 'anulado'] : ['pendiente', 'liquidado', 'anulado']) as $e)<option @selected(request('estado') === $e)>{{ $e }}</option>@endforeach</select></div><div><button class="boton">Filtrar</button></div></form>
    @if($crea)
        <form method="POST" action="{{ route('almacen.cargos.agregar') }}" class="tarjeta">@csrf<h2>Agregar cargo {{ $bodega ? 'a una orden' : 'opcional o manual' }}</h2><input type="hidden" name="circuito" value="{{ $c }}">
            <div class="fila">
                @if($bodega)<div><label>ID de la orden de servicio</label><input type="number" name="orden_id" required></div>
                @else<div><label>ID del cliente</label><input type="number" name="cliente_id" required></div><div><label>ID del recibo (opcional)</label><input type="number" name="recibo_id"></div>@endif
                <div><label>Concepto del tarifario</label><select name="tarifa_id"><option value="">— manual —</option>@foreach($conceptos as $x)<option value="{{ $x->id }}">{{ $x->nombre }}</option>@endforeach</select></div>
                <div><label>Cantidad</label><input type="number" step="0.0001" name="cantidad" value="1" required></div><div><label>Precio (manual o para cambiar el de lista)</label><input type="number" step="0.0001" name="precio"></div>
                <div><label>Nombre (manual)</label><input name="nombre" maxlength="160"></div><div><button class="boton">Agregar</button></div>
            </div></form>
    @endif
    <div class="tarjeta tabla-wrap">
        <table><thead><tr><th>Cliente</th><th>Concepto</th>@if($bodega)<th>Orden</th><th>Detalle</th>@else<th>Evento</th><th>Cantidad</th><th>Precio</th>@endif<th>Total USD</th><th>Estado</th>@if($anula)<th></th>@endif</tr></thead><tbody>
        @forelse($cargos as $x)
            <tr class="{{ $x->estaEn('anulado') ? 'anulado' : '' }}"><td>{{ $x->cliente->nombre }}</td>
                @if($bodega)<td>{{ $x->descripcion }}</td><td>{{ $x->orden?->numero }}</td><td>{{ $x->detalle }}</td><td>{{ number_format((float) $x->monto, 2, ',', '.') }}</td>
                @else<td>{{ $x->nombre }}</td><td>{{ $x->evento }}</td><td>{{ (float) $x->cantidad }}</td><td>{{ (float) $x->precio }}</td><td>{{ number_format((float) $x->total, 4, ',', '.') }}</td>@endif
                <td>{{ $x->estado->nombre }}</td>
                @if($anula)<td>@if($x->estaEn('pendiente'))<form method="POST" action="{{ route('almacen.cargos.anular', [$c, $x->id]) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo" required minlength="5" size="14"><button class="boton secundario">Anular</button></form>@endif</td>@endif</tr>
        @empty
            <tr><td colspan="9">No hay cargos.</td></tr>
        @endforelse
        </tbody></table>
        {{ $cargos->links() }}
    </div>
@endsection
