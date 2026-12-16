{{-- Mantenimiento: buscador de registros, matriz "que se puede editar y hasta cuando" y libro de ultimas correcciones. --}}
@extends('layouts.app')
@section('titulo', 'Mantenimiento')

@section('contenido')
    <div class="cabecera"><div><h1>Mantenimiento</h1><div class="sub">Corregí datos y estados desde acá, hasta el punto de no retorno de cada etapa. Todo queda con motivo, autor y se puede revertir.</div></div></div>
    <form method="GET" class="tarjeta fila">
        <div><label for="q">Buscar guía (AWB) o booking (número o referencia)</label><input id="q" name="q" value="{{ $q }}" placeholder="Ej.: 134-1234 o 57" autofocus></div>
        <div><button class="boton">Buscar</button></div>
    </form>
    @if($q !== '')
        <div class="tarjeta">
            <h2>Resultados</h2>
            @forelse($resultados as [$texto, $entidad, $id])
                <div><a href="{{ route('correcciones.show', [$entidad, $id]) }}">{{ $texto }}</a></div>
            @empty
                <div class="sub">No se encontró nada con «{{ $q }}».</div>
            @endforelse
        </div>
    @endif
    <div class="tarjeta tabla-wrap">
        <h2>Qué se puede editar y hasta cuándo</h2>
        <div class="sub">Sale de los puntos de no retorno activos (Administración &gt; Puntos de no retorno). Un campo sin condiciones se edita en cualquier etapa.</div>
        @foreach($matriz as $entidad => $filas)
            <h3>{{ $entidad }}</h3>
            <table>
                <thead><tr><th>Campo</th><th>No se puede editar cuando…</th></tr></thead>
                <tbody>@foreach($filas as $f)<tr><td>{{ $f['campo'] }}</td><td>@forelse($f['bloqueos'] as $b){{ $b }}<br>@empty<span class="sub">Siempre editable</span>@endforelse</td></tr>@endforeach</tbody>
            </table>
        @endforeach
    </div>
    <div class="tarjeta tabla-wrap">
        <h2>Últimas correcciones</h2>
        <table>
            <thead><tr><th>Fecha</th><th>Quién</th><th>Registro</th><th>Campo</th><th>Antes</th><th>Después</th><th>Motivo</th></tr></thead>
            <tbody>@forelse($libro as $c)<tr><td>{{ $c->created_at->format('d/m/Y H:i') }}</td><td>{{ $c->usuario?->nombre }}</td><td><a href="{{ route('correcciones.show', [$c->entidad, $c->registro_id]) }}">{{ $c->entidad }} #{{ $c->registro_id }}</a></td><td>{{ $c->campo }}</td><td>{{ $c->valor_anterior ?? '—' }}</td><td>{{ $c->valor_nuevo ?? '—' }}</td><td>{{ $c->motivo }}</td></tr>@empty<tr><td colspan="7">Todavía no hay correcciones.</td></tr>@endforelse</tbody>
        </table>
    </div>
@endsection
