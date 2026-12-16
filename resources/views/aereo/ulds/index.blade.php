{{-- ULD armadas: lista por vuelo y alta de una ULD nueva. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('aereo.ulds.modificar'); @endphp
@section('titulo', 'ULD')

@section('contenido')
    <div class="cabecera"><div><h1>ULD armadas</h1><div class="sub">Contenedores y pallets que se arman para cada vuelo, con las guías que llevan.</div></div></div>
    <form method="GET" class="tarjeta fila">
        <div><label>Vuelo</label><input name="vuelo" value="{{ request('vuelo') }}"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option><option value="abierta" @selected(request('estado') === 'abierta')>abierta</option><option value="cerrada" @selected(request('estado') === 'cerrada')>cerrada</option></select></div>
        <div><button class="boton">Filtrar</button></div>
    </form>
    @if($puede)
        <form method="POST" action="{{ route('aereo.ulds.store') }}" class="tarjeta fila">
            @csrf
            <div><label>Vuelo</label><select name="vuelo_id" required>@foreach($vuelos as $v)<option value="{{ $v->id }}">{{ $v->numero_vuelo }} · {{ $v->aerolinea->nombre }}</option>@endforeach</select></div>
            <div><label>Tipo</label><select name="uld_tipo_id" required>@foreach($tipos as $t)<option value="{{ $t->id }}">{{ $t->etiqueta() }}</option>@endforeach</select></div>
            <div><label>Número de ULD</label><input name="numero" required maxlength="30"></div>
            <div><label>Destino</label><input name="destino" maxlength="10"></div>
            <div><button class="boton">Armar ULD</button></div>
        </form>
    @endif
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>ULD</th><th>Tipo</th><th>Vuelo</th><th>Destino</th><th>Guías</th><th>Estado</th></tr></thead>
            <tbody>@forelse($ulds as $u)<tr><td><a href="{{ route('aereo.ulds.show', $u->id) }}">{{ $u->numero }}</a></td><td>{{ $u->tipo->codigo }} ({{ $u->tipo->cubierta }})</td><td>{{ $u->vuelo->numero_vuelo }}</td><td>{{ $u->destino ?: '—' }}</td><td>{{ $u->cargas_count }}</td><td>{{ $u->estado->nombre }}</td></tr>@empty<tr><td colspan="6">No hay ULD.</td></tr>@endforelse</tbody>
        </table>
        {{ $ulds->links() }}
    </div>
@endsection
