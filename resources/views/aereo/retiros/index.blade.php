{{-- Listado de ordenes de retiro (PU): numero, empresa, de donde se retira, lineas y estado. --}}
@extends('layouts.app')
@section('titulo', 'Retiros')

@section('contenido')
    <div class="cabecera">
        <div><h1>Órdenes de retiro</h1><div class="sub">Carga que MCL manda a retirar en la bodega de una aerolínea o handler y llevar a su bodega.</div></div>
        @if(auth()->user()->tienePermiso('aereo.retiros.crear'))<div><a class="btn" href="{{ route('aereo.retiros.create') }}">Nueva orden</a></div>@endif
    </div>

    <form method="GET" class="tarjeta filtros">
        <div><label>Número, empresa, lugar o AWB</label><input type="text" name="q" value="{{ $filtros['q'] ?? '' }}"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach($estados as $c => $n)<option value="{{ $c }}" @selected(($filtros['estado'] ?? '') === $c)>{{ $n }}</option>@endforeach</select></div>
        <div style="flex:0"><button class="btn" type="submit">Filtrar</button></div>
    </form>

    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Número</th><th>Fecha programada</th><th>Empresa</th><th>Retira en</th><th>Líneas</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse($retiros as $r)
                <tr>
                    <td><a class="mono" href="{{ route('aereo.retiros.show', $r->id) }}">{{ $r->numero }}</a></td>
                    <td>{{ $r->retiro_programado_en?->format('d/m/Y H:i') ?? '—' }}</td>
                    <td>{{ $r->empresa_transporte ?: '—' }}</td>
                    <td>{{ $r->ubicacion_retiro ?: '—' }}</td>
                    <td>{{ $r->lineas_vigentes }}</td>
                    <td><span class="etiqueta {{ $r->estado->codigo }}">{{ $r->estado->nombre }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">No hay órdenes con esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $retiros->links() }}
    </div>
@endsection
