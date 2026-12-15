{{-- Listado de guias con filtros por AWB, estado y vuelo. --}}
@extends('layouts.app')
@section('titulo', 'Guías')

@section('contenido')
    <div class="cabecera"><div><h1>Guías aéreas (AWB)</h1><div class="sub">La guía es la unidad que se recibe, arma y despacha. Se crean desde su booking.</div></div></div>

    <form method="GET" class="tarjeta filtros">
        <div><label>AWB</label><input type="text" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="134-1234…"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach($estados as $c => $n)<option value="{{ $c }}" @selected(($filtros['estado'] ?? '') === $c)>{{ $n }}</option>@endforeach</select></div>
        <div style="flex:0"><button class="btn" type="submit">Filtrar</button></div>
    </form>

    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>AWB</th><th>Vuelo</th><th>Cliente</th><th>Piezas</th><th class="derecha">Cobrable kg</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse($guias as $g)
                <tr>
                    <td><a class="mono" href="{{ route('aereo.guias.show', $g->id) }}">{{ substr($g->awb_normalizado, 0, 3) }}-{{ substr($g->awb_normalizado, 3) }}</a></td>
                    <td><a href="{{ route('aereo.vuelos.show', $g->booking->vuelo_id) }}">{{ $g->booking->vuelo->numero_vuelo }}</a></td>
                    <td><a href="{{ route('aereo.bookings.show', $g->booking_id) }}">{{ $g->booking->cliente->nombre }}</a></td>
                    <td>{{ $g->piezas_declaradas }}</td>
                    <td class="derecha">{{ number_format($g->peso_cobrable_kg, 1, ',', '.') }}</td>
                    <td><span class="etiqueta {{ $g->estado->codigo }}">{{ $g->estado->nombre }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">No hay guías con esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $guias->links() }}
    </div>
@endsection
