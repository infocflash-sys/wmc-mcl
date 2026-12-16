{{-- Recibos de almacen (WR): lista con filtros y alta. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('almacen.recibos.crear'); @endphp
@section('titulo', 'Recibos de almacén')

@section('contenido')
    <div class="cabecera"><div><h1>Recibos de almacén</h1><div class="sub">Carga que los clientes dejan en la bodega hasta que sale en un contenedor.</div></div></div>
    <form method="GET" class="tarjeta fila">
        <div><label>Buscar (WR, PO, contenedor)</label><input name="q" value="{{ request('q') }}"></div>
        @unless(auth()->user()->cliente_id)<div><label>Cliente</label><select name="cliente_id"><option value="">Todos</option>@foreach($clientes as $c)<option value="{{ $c->id }}" @selected(request('cliente_id') == $c->id)>{{ $c->nombre }}</option>@endforeach</select></div>@endunless
        <div><label>Carga</label><select name="tipo_carga"><option value="">Todas</option>@foreach($tipos as $k => $t)<option value="{{ $k }}" @selected(request('tipo_carga') === $k)>{{ $t }}</option>@endforeach</select></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach(['recibido', 'reservado', 'despachado', 'cancelado', 'fusionado'] as $e)<option @selected(request('estado') === $e)>{{ $e }}</option>@endforeach</select></div>
        <div><button class="boton">Filtrar</button></div>
    </form>
    @if($puede)
        <form method="POST" action="{{ route('almacen.recibos.store') }}" class="tarjeta fila">
            @csrf
            <div><label>Cliente</label><select name="cliente_id" required>@foreach($clientes as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
            <div><label>Carga</label><select name="tipo_carga">@foreach($tipos as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select></div>
            <div><label>PO</label><input name="po_numero" maxlength="80"></div>
            <div><label>Consignatario</label><input name="consignatario" maxlength="160"></div>
            <div><label>Piezas declaradas</label><input type="number" name="piezas_declaradas" min="0"></div>
            <div><button class="boton">Nuevo recibo</button></div>
        </form>
    @endif
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>WR</th><th>Cliente</th><th>PO</th><th>Carga</th><th>Cant.</th><th>CBM</th><th>Kg</th><th>Contenedor</th><th>Estado</th></tr></thead>
            <tbody>@forelse($recibos as $r)<tr class="{{ $r->estaEn('cancelado') ? 'anulado' : '' }}"><td><a href="{{ route('almacen.recibos.show', $r->id) }}">{{ $r->numero }}</a></td><td>{{ $r->cliente->nombre }}</td><td>{{ $r->po_numero }}</td><td>{{ $tipos[$r->tipo_carga] ?? $r->tipo_carga }}</td><td>{{ $r->total_cantidad }}</td><td>{{ number_format($r->total_cbm, 2, ',', '.') }}</td><td>{{ number_format($r->total_peso_kg, 1, ',', '.') }}</td><td>{{ $r->contenedor_numero }}</td><td>{{ $r->estado->nombre }}</td></tr>@empty<tr><td colspan="9">No hay recibos.</td></tr>@endforelse</tbody>
        </table>
        {{ $recibos->links() }}
    </div>
@endsection
