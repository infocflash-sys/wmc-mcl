{{-- Listado de holds de carga (retenciones de la autoridad) con su estado. --}}
@extends('layouts.app')
@section('titulo', 'Holds')

@section('contenido')
    <div class="cabecera"><div><h1>Holds de carga</h1><div class="sub">Carga retenida por la autoridad. Se informan desde la guía.</div></div><a class="boton secundario" href="{{ route('aereo.holds.sin_resolver') }}">Sin resolver</a></div>

    <form method="GET" class="tarjeta filtros">
        <div><label>AWB</label><input type="text" name="q" value="{{ $filtros['q'] ?? '' }}"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach($estados as $c => $n)<option value="{{ $c }}" @selected(($filtros['estado'] ?? '') === $c)>{{ $n }}</option>@endforeach</select></div>
        <div style="flex:0"><button class="btn" type="submit">Filtrar</button></div>
    </form>

    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>#</th><th>Guía</th><th>Cliente</th><th>Vuelo</th><th>Bolsa</th><th>Caja</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse($holds as $h)
                <tr>
                    <td><a href="{{ route('aereo.holds.show', $h->id) }}">#{{ $h->id }}</a></td>
                    <td><a class="mono" href="{{ route('aereo.guias.show', $h->guia_id) }}">{{ substr($h->guia->awb_normalizado, 0, 3) }}-{{ substr($h->guia->awb_normalizado, 3) }}</a></td>
                    <td>{{ $h->guia->booking->cliente->nombre }}</td>
                    <td>{{ $h->guia->booking->vuelo->numero_vuelo }}</td>
                    <td>{{ $h->tiene_bolsa ? 'Sí' : 'No' }}</td><td>{{ $h->tiene_caja ? 'Sí' : 'No' }}</td>
                    <td><span class="etiqueta {{ $h->estado->codigo }}">{{ $h->estado->nombre }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="vacio">No hay holds con esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $holds->links() }}
    </div>
@endsection
