{{-- Listado de manifiestos de bolsas (todas las versiones) con busqueda por AWB. --}}
@extends('layouts.app')
@section('titulo', 'Manifiestos')

@section('contenido')
    <div class="cabecera"><div><h1>Manifiestos de bolsas</h1><div class="sub">Lista de bolsas que el cliente sube por guía. Cada subida es una versión nueva; la última queda vigente.</div></div></div>
    <form method="GET" class="tarjeta filtros">
        <div><label>AWB</label><input type="text" name="q" value="{{ $filtros['q'] ?? '' }}"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option><option value="vigente" @selected(($filtros['estado'] ?? '') === 'vigente')>Vigente</option><option value="reemplazado" @selected(($filtros['estado'] ?? '') === 'reemplazado')>Reemplazado</option></select></div>
        <div style="flex:0"><button class="btn" type="submit">Filtrar</button></div>
    </form>
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Guía</th><th>Cliente</th><th>Versión</th><th>Bolsas</th><th>Paquetes</th><th>Kg</th><th>Coincide</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse($manifiestos as $m)
                <tr>
                    <td><a class="mono" href="{{ route('aereo.manifiestos.show', $m->id) }}">{{ $m->guia->awb_normalizado }}</a></td>
                    <td>{{ $m->guia->booking->cliente->nombre }}</td><td>v{{ $m->version }}</td>
                    <td>{{ number_format($m->total_bolsas, 0, ',', '.') }}</td><td>{{ number_format($m->total_paquetes, 0, ',', '.') }}</td><td>{{ number_format($m->total_kg, 1, ',', '.') }}</td>
                    <td>{{ $m->coincide_piezas ? 'Sí' : 'No' }}</td>
                    <td><span class="etiqueta {{ $m->estado->codigo }}">{{ $m->estado->nombre }}</span></td>
                </tr>
            @empty
                <tr><td colspan="8" class="vacio">No hay manifiestos con esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $manifiestos->links() }}
    </div>
@endsection
