{{-- Listado de bookings con filtros (vuelo, cliente, estado) y paginacion. --}}
@extends('layouts.app')
@section('titulo', 'Bookings')

@section('contenido')
    <div class="cabecera">
        <div><h1>Bookings</h1><div class="sub">Reserva de un cliente en un vuelo. Su estado se deriva de sus guías.</div></div>
        @if(auth()->user()->tienePermiso('aereo.bookings.crear'))<a class="btn" href="{{ route('aereo.bookings.create') }}">Nuevo booking</a>@endif
    </div>

    <form method="GET" class="tarjeta filtros">
        <div><label>Referencia o AWB</label><input type="text" name="q" value="{{ $filtros['q'] ?? '' }}"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach($estados as $c => $n)<option value="{{ $c }}" @selected(($filtros['estado'] ?? '') === $c)>{{ $n }}</option>@endforeach</select></div>
        <div><label>Cliente</label><select name="cliente_id"><option value="">Todos</option>@foreach($clientes as $c)<option value="{{ $c->id }}" @selected(($filtros['cliente_id'] ?? '') == $c->id)>{{ $c->nombre }}</option>@endforeach</select></div>
        <div style="flex:0"><button class="btn" type="submit">Filtrar</button></div>
    </form>

    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>#</th><th>Vuelo</th><th>Cliente</th><th>Tipo</th><th>Referencia</th><th>Guías</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse($bookings as $b)
                <tr>
                    <td><a href="{{ route('aereo.bookings.show', $b->id) }}">#{{ $b->id }}</a></td>
                    <td><a href="{{ route('aereo.vuelos.show', $b->vuelo_id) }}">{{ $b->vuelo->numero_vuelo }}</a> <span class="suave">{{ $b->vuelo->origen->codigo_iata }}→{{ $b->vuelo->destino->codigo_iata }}</span></td>
                    <td>{{ $b->cliente->nombre }}</td><td>{{ $b->tipo->nombre }}</td><td>{{ $b->referencia ?: '—' }}</td><td>{{ $b->guias_count }}</td>
                    <td><span class="etiqueta {{ $b->estado->codigo }}">{{ $b->estado->nombre }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="vacio">No hay bookings con esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $bookings->links() }}
    </div>
@endsection
