{{-- Ficha de una ULD: peso, guias cargadas (quitar con motivo), carga de guias del vuelo, cerrar / reabrir. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('aereo.ulds.modificar'); $abierta = $uld->estaEn('abierta'); $max = $uld->tipo->peso_maximo_kg; @endphp
@section('titulo', 'ULD ' . $uld->numero)

@section('contenido')
    <div class="cabecera"><div><h1>ULD {{ $uld->numero }}</h1><div class="sub">{{ $uld->tipo->etiqueta() }} · vuelo {{ $uld->vuelo->numero_vuelo }} · {{ $uld->estado->nombre }}</div></div></div>
    <div class="tarjeta">
        <h2>Peso</h2>
        <div>Bruto calculado: <b>{{ number_format($pesoBruto, 1, ',', '.') }} kg</b> de {{ number_format($max, 0, ',', '.') }} kg (tara {{ $uld->tipo->tara_kg }} kg incluida) · quedan {{ number_format(max(0, $max - $pesoBruto), 1, ',', '.') }} kg</div>
        @if($puede)
            <form method="POST" action="{{ route('aereo.ulds.accion', [$uld->id, $abierta ? 'cerrar' : 'reabrir']) }}" class="en-linea">@csrf
                @if(! $abierta)<input name="motivo" placeholder="Motivo para reabrir" required minlength="5">@endif
                <button class="boton">{{ $abierta ? 'Cerrar ULD' : 'Reabrir ULD' }}</button>
            </form>
        @endif
    </div>
    <div class="tarjeta tabla-wrap">
        <h2>Guías cargadas ({{ $cargadas->count() }})</h2>
        <table>
            <thead><tr><th>AWB</th><th>Cliente</th><th>Piezas</th><th>Kilos</th><th></th></tr></thead>
            <tbody>@forelse($cargadas as $c)<tr><td>{{ $c->guia->awb_normalizado }}</td><td>{{ $c->guia->booking->cliente->nombre }}</td><td>{{ $c->piezas }}</td><td>{{ number_format($c->peso_kg, 1, ',', '.') }}</td>
                <td>@if($puede && $abierta)<form method="POST" action="{{ route('aereo.ulds.quitar', [$uld->id, $c->id]) }}" class="en-linea">@csrf<input name="motivo" placeholder="Motivo" required minlength="5"><button class="boton secundario">Quitar</button></form>@endif</td></tr>@empty<tr><td colspan="5">Sin guías cargadas.</td></tr>@endforelse</tbody>
        </table>
    </div>
    @if($puede && $abierta)
        <form method="POST" action="{{ route('aereo.ulds.cargar', $uld->id) }}" class="tarjeta fila">
            @csrf<h2>Cargar una guía del vuelo</h2>
            <div><label>Guía</label><select name="guia_id" required>@foreach($disponibles as $g)<option value="{{ $g->id }}">{{ $g->awb_normalizado }} · {{ $g->booking->cliente->nombre }} · {{ $g->peso_bruto_kg }} kg</option>@endforeach</select></div>
            <div><label>Piezas (opcional)</label><input type="number" name="piezas" min="1"></div>
            <div><label>Kilos (opcional)</label><input type="number" name="peso_kg" step="0.001" min="0"></div>
            <div><button class="boton">Cargar</button></div>
        </form>
    @endif
    @include('correcciones._enlace', ['entidad' => 'uld', 'id' => $uld->id])
@endsection
