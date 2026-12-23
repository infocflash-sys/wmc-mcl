{{-- Tablero de bodega aereo: estado de cada guia (booking, documental, recibida, built, despachada, entregada). Solo lectura. --}}
@extends('layouts.app')
@section('titulo', 'Tablero de bodega')

@section('contenido')
    @php
        $nombres = ['booking' => 'Booking', 'documental' => 'Documental', 'recibida' => 'Recibida', 'built' => 'Built', 'despachada' => 'Despachada', 'entregada' => 'Entregada'];
    @endphp
    <div class="cabecera"><div><h1>Tablero de bodega</h1><div class="sub">El estado de cada guía en un solo lugar. Se calcula al consultar, nunca queda desfasado.</div></div></div>

    <div class="tarjetas-estado">
        @foreach($estados as $e)
            <a class="tarjeta tarjeta-estado {{ $filtros['estado'] === $e ? 'activa' : '' }}" href="{{ route('aereo.tablero.index', ['filtrar' => 1, 'estado' => $e, 'cliente_id' => $filtros['cliente_id'], 'buscar' => $filtros['buscar']]) }}">
                <div class="num">{{ $por_estado[$e] }}</div><div class="etq">{{ $nombres[$e] }}</div>
            </a>
        @endforeach
    </div>

    <form method="GET" class="tarjeta filtros-tablero">
        <input type="hidden" name="filtrar" value="1">
        <label>AWB <input type="text" name="buscar" value="{{ $filtros['buscar'] }}" placeholder="Número de guía"></label>
        <label>Cliente <select name="cliente_id"><option value="">Todos</option>@foreach($clientes as $c)<option value="{{ $c->id }}" @selected((string) $filtros['cliente_id'] === (string) $c->id)>{{ $c->nombre }}</option>@endforeach</select></label>
        <label>Estado <select name="estado"><option value="">Todos</option>@foreach($estados as $e)<option value="{{ $e }}" @selected($filtros['estado'] === $e)>{{ $nombres[$e] }}</option>@endforeach</select></label>
        <label class="marca"><input type="checkbox" name="en_bodega" value="1" @checked($filtros['en_bodega'])> Solo lo que sigue en bodega</label>
        <button class="boton">Filtrar</button>
    </form>

    <div class="tarjeta tabla-wrap">
        <h2>{{ $total }} guías @if($total > $filas->count()) · se muestran las primeras {{ $filas->count() }} @endif</h2>
        <table>
            <thead><tr><th>AWB</th><th>Cliente</th><th>Vuelo</th><th>Estado</th><th>Desde</th><th>Piezas</th><th>Peso kg</th><th>ULD</th></tr></thead>
            <tbody>
            @forelse($filas as $f)
                <tr>
                    <td><a href="{{ route('aereo.guias.show', $f->id) }}">{{ $f->awb_normalizado }}</a></td>
                    <td>{{ $f->cliente }}</td>
                    <td>{{ $f->numero_vuelo }}</td>
                    <td><span class="estado-tablero e-{{ $f->estado }}">{{ $nombres[$f->estado] }}</span></td>
                    <td>{{ $f->fecha_estado ? \Illuminate\Support\Carbon::parse($f->fecha_estado)->format('d/m/Y H:i') : '' }}</td>
                    <td>{{ $f->piezas_declaradas }}</td>
                    <td>{{ number_format((float) $f->peso_bruto_kg, 1, ',', '.') }}</td>
                    <td>{{ $f->ulds }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No hay guías con esos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
