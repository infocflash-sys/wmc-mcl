{{-- Listado de splits (controles de bolsas por escaneo). --}}
@extends('layouts.app')
@section('titulo', 'Splits')

@section('contenido')
    <div class="cabecera"><div><h1>Splits</h1><div class="sub">Control de bolsas por escaneo contra el manifiesto de la guía.</div></div></div>
    <form method="GET" class="tarjeta filtros">
        <div><label>AWB</label><input type="text" name="q" value="{{ $filtros['q'] ?? '' }}"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach($estados as $c => $n)<option value="{{ $c }}" @selected(($filtros['estado'] ?? '') === $c)>{{ $n }}</option>@endforeach</select></div>
        <div style="flex:0"><button class="btn" type="submit">Filtrar</button></div>
    </form>
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Split</th><th>Guía</th><th>Esperadas</th><th>Agente</th><th>Inicio</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse($splits as $s)
                <tr><td><a href="{{ route('aereo.splits.show', $s->id) }}">#{{ $s->id }}</a></td><td class="mono">{{ $s->guia->awb_normalizado }}</td><td>{{ $s->esperadas }}</td><td>{{ $s->agente ?: '—' }}</td><td>{{ $s->iniciado_en?->format('d/m/Y H:i') }}</td><td><span class="etiqueta {{ $s->estado->codigo }}">{{ $s->estado->nombre }}</span></td></tr>
            @empty
                <tr><td colspan="6" class="vacio">No hay splits.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $splits->links() }}
    </div>
@endsection
