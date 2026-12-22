{{-- Carga aerea: lista de liquidaciones (una por cliente y vuelo) con filtros y armado desde los cargos pendientes. --}}
@extends('layouts.app')
@php $genera = auth()->user()->tienePermiso('aereo.liquidaciones.generar'); @endphp
@section('titulo', 'Liquidaciones aéreas')

@section('contenido')
    <div class="cabecera"><div><h1>Liquidaciones aéreas</h1><div class="sub">Juntan los cargos pendientes de un cliente en un vuelo. La factura legal sale de la liquidación cuando exista la conexión fiscal.</div></div>
        <a class="boton secundario" href="{{ route('aereo.liquidaciones.pendientes') }}">Pendientes de liquidar</a> <a class="boton secundario" href="{{ route('aereo.liquidaciones.cruce') }}">Cruce guías y cargos</a></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($genera)
        <form method="POST" action="{{ route('aereo.liquidaciones.generar') }}" class="tarjeta fila">@csrf
            <div><label>ID del cliente</label><input type="number" name="cliente_id" required></div><div><label>ID del vuelo</label><input type="number" name="vuelo_id" required></div>
            <div><label>Impuesto USD</label><input type="number" step="0.01" name="impuesto"></div><div><label>Ajuste USD</label><input type="number" step="0.01" name="ajuste_monto"></div>
            <div><label>Nota del ajuste</label><input name="ajuste_nota" maxlength="255"></div><div><label>Fecha comercial</label><input type="date" name="fecha_comercial"></div>
            <div><button class="boton">Armar borrador</button></div></form>
    @endif
    <form method="GET" class="tarjeta fila"><div><label>Número</label><input name="q" value="{{ request('q') }}"></div><div><label>Cliente</label><input name="cliente" value="{{ request('cliente') }}"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach(['borrador', 'emitida', 'cobrada', 'anulada'] as $e)<option @selected(request('estado') === $e)>{{ $e }}</option>@endforeach</select></div><div><button class="boton">Filtrar</button></div></form>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Número</th><th>Cliente</th><th>Vuelo</th><th>Fecha comercial</th><th>Total USD</th><th>Estado</th></tr></thead><tbody>
        @forelse($liquidaciones as $l)
            <tr class="{{ $l->estaEn('anulada') ? 'anulado' : '' }}"><td><a href="{{ route('aereo.liquidaciones.show', $l->id) }}">{{ $l->numero ?? 'Borrador #' . $l->id }}</a></td><td>{{ $l->cliente->nombre }}</td><td>{{ $l->vuelo_numero }}</td>
                <td>{{ $l->fecha_comercial?->format('d/m/Y') }}</td><td>{{ number_format((float) $l->total, 2, ',', '.') }}</td><td>{{ $l->estado->nombre }}</td></tr>
        @empty<tr><td colspan="6">No hay liquidaciones.</td></tr>@endforelse
    </tbody></table>{{ $liquidaciones->links() }}</div>
@endsection
