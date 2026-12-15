{{-- Listado de recepciones con su estado y progreso. --}}
@extends('layouts.app')
@section('titulo', 'Recepciones')

@section('contenido')
    <div class="cabecera"><div><h1>Recepciones</h1><div class="sub">Ingreso físico de la carga en bodega. Se abren desde la guía.</div></div></div>

    <form method="GET" class="tarjeta filtros">
        <div><label>AWB</label><input type="text" name="q" value="{{ $filtros['q'] ?? '' }}"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach($estados as $c => $n)<option value="{{ $c }}" @selected(($filtros['estado'] ?? '') === $c)>{{ $n }}</option>@endforeach</select></div>
        <div style="flex:0"><button class="btn" type="submit">Filtrar</button></div>
    </form>

    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>#</th><th>Guía</th><th>Cliente</th><th>Tipo de carga</th><th>Bultos</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse($recepciones as $r)
                <tr>
                    <td><a href="{{ route('aereo.recepciones.show', $r->id) }}">#{{ $r->id }}</a></td>
                    <td><a class="mono" href="{{ route('aereo.guias.show', $r->guia_id) }}">{{ substr($r->guia->awb_normalizado, 0, 3) }}-{{ substr($r->guia->awb_normalizado, 3) }}</a></td>
                    <td>{{ $r->guia->booking->cliente->nombre }}</td><td>{{ $r->tipoCarga->nombre }}</td><td>{{ $r->bultos_count }}</td>
                    <td><span class="etiqueta {{ $r->estado->codigo }}">{{ $r->estado->nombre }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">No hay recepciones con esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $recepciones->links() }}
    </div>
@endsection
