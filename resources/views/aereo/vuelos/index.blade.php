{{-- Listado de vuelos con filtros y marca de corte vencido. --}}
@extends('layouts.app')
@section('titulo', 'Vuelos')

@section('contenido')
    <div class="cabecera">
        <div><h1>Vuelos</h1><div class="sub">Horas en la zona del aeropuerto de origen (en la base se guardan en UTC).</div></div>
        @if(auth()->user()->tienePermiso('aereo.vuelos.crear'))<a class="btn" href="{{ route('aereo.vuelos.create') }}">Nuevo vuelo</a>@endif
    </div>

    <form method="GET" class="tarjeta filtros">
        <div><label>Vuelo</label><input type="text" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Número"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach($estados as $c => $n)<option value="{{ $c }}" @selected(($filtros['estado'] ?? '') === $c)>{{ $n }}</option>@endforeach</select></div>
        <div><label>Aerolínea</label><select name="aerolinea_id"><option value="">Todas</option>@foreach($aerolineas as $a)<option value="{{ $a->id }}" @selected(($filtros['aerolinea_id'] ?? '') == $a->id)>{{ $a->nombre }}</option>@endforeach</select></div>
        <div><label>Salida desde</label><input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}"></div>
        <div><label>Salida hasta</label><input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}"></div>
        <div style="flex:0"><button class="btn" type="submit">Filtrar</button></div>
    </form>

    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Vuelo</th><th>Aerolínea</th><th>Ruta</th><th>Salida (local)</th><th>Corte docs.</th><th>Bookings</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse($vuelos as $v)
                <tr>
                    <td><a href="{{ route('aereo.vuelos.show', $v->id) }}"><strong>{{ $v->numero_vuelo }}</strong></a>@if($v->compartido) <span class="etiqueta">compartido</span>@endif</td>
                    <td>{{ $v->aerolinea->nombre }}</td>
                    <td>{{ $v->origen->codigo_iata }} → {{ $v->destino->codigo_iata }}</td>
                    <td>{{ $v->salidaLocal()->format('d/m/Y H:i') }}</td>
                    <td>@if($v->corte_documentos){{ $v->corteLocal()->format('d/m H:i') }}@if($v->corteVencido()) <span class="etiqueta cancelado">vencido</span>@endif @else <span class="suave">—</span>@endif</td>
                    <td>{{ $v->bookings_count }}</td>
                    <td><span class="etiqueta {{ $v->estado->codigo }}">{{ $v->estado->nombre }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="vacio">No hay vuelos con esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $vuelos->links() }}
    </div>
@endsection
