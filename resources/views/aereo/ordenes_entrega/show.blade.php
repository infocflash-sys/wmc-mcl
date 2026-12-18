{{-- Ficha de una orden de entrega: guias, ULD, despacho y seguimiento del camion. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('aereo.ordenes_entrega.modificar'); $borrador = $o->estaEn('borrador'); @endphp
@section('titulo', $o->numero)

@section('contenido')
    <div class="cabecera"><div><h1>{{ $o->numero }}</h1><div class="sub">{{ $o->estado->nombre }} · {{ $custodias[$o->metodo_custodia] ?? $o->metodo_custodia }}{{ $o->sello_numero ? ' · sello ' . $o->sello_numero : '' }} · {{ $o->empresa?->nombre ?: 'sin empresa' }}</div></div>
        @if($puede && $borrador)<form method="POST" action="{{ route('aereo.ordenes_entrega.despachar', $o->id) }}">@csrf<button class="boton">Despachar orden</button></form>@endif</div>
    <div class="tarjeta tabla-wrap">
        <h2>Guías ({{ $guias->count() }})</h2>
        <table>
            <thead><tr><th>AWB</th><th>Piezas</th><th>Kilos</th><th>Destino</th><th>Aerolínea</th><th>Vuelo</th><th></th></tr></thead>
            <tbody>@forelse($guias as $g)<tr><td>{{ $g->awb }}</td><td>{{ $g->piezas }}</td><td>{{ number_format($g->peso_kg, 1, ',', '.') }}</td><td>{{ $g->destino }}</td><td>{{ $g->aerolinea }}</td><td>{{ $g->vuelo_numero }}</td>
                <td>@if($puede && $borrador)<form method="POST" action="{{ route('aereo.ordenes_entrega.quitar', [$o->id, 'guia', $g->id]) }}" class="en-linea">@csrf<input name="motivo" placeholder="Motivo" required minlength="5"><button class="boton secundario">Quitar</button></form>@endif</td></tr>@empty<tr><td colspan="7">Sin guías.</td></tr>@endforelse</tbody>
        </table>
        @if($puede && $borrador)<form method="POST" action="{{ route('aereo.ordenes_entrega.guia', $o->id) }}" class="fila">@csrf<div><label>Agregar guía (AWB)</label><input name="awb" required></div><div><button class="boton">Agregar</button></div></form>@endif
    </div>
    <div class="tarjeta tabla-wrap">
        <h2>ULD ({{ $ulds->count() }})</h2>
        <table><tbody>@forelse($ulds as $u)<tr><td>{{ $u->uld_numero }}</td><td>{{ $u->uld_id ? 'armada en el sistema' : 'sin ULD armada' }}</td>
            <td>@if($puede && $borrador)<form method="POST" action="{{ route('aereo.ordenes_entrega.quitar', [$o->id, 'uld', $u->id]) }}" class="en-linea">@csrf<input name="motivo" placeholder="Motivo" required minlength="5"><button class="boton secundario">Quitar</button></form>@endif</td></tr>@empty<tr><td>Sin ULD.</td></tr>@endforelse</tbody></table>
        @if($puede && $borrador)<form method="POST" action="{{ route('aereo.ordenes_entrega.uld', $o->id) }}" class="fila">@csrf<div><label>Agregar ULD (número)</label><input name="uld_numero" required></div><div><button class="boton">Agregar</button></div></form>@endif
    </div>
    <div class="tarjeta tabla-wrap">
        <h2>Seguimiento del camión</h2>
        @if($o->seguimiento)
            <table><tbody>@foreach($hitos as $col => $etiqueta)<tr><td>{{ $etiqueta }}</td><td>{{ $o->seguimiento->{$col}?->format('d/m/Y H:i') ?? '—' }}</td>
                <td>@if($puede && ! $o->seguimiento->{$col})<form method="POST" action="{{ route('aereo.ordenes_entrega.hito', [$o->id, $col]) }}">@csrf<button class="boton secundario">Marcar ahora</button></form>@endif</td></tr>@endforeach</tbody></table>
        @else
            <div class="sub">Se abre al despachar la orden.</div>
        @endif
    </div>
    @include('correcciones._enlace', ['entidad' => 'orden_entrega', 'id' => $o->id])
@endsection
