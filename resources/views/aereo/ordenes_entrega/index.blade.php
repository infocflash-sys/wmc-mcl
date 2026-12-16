{{-- Ordenes de entrega (DO): lista y alta. --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('aereo.ordenes_entrega.modificar'); @endphp
@section('titulo', 'Órdenes de entrega')

@section('contenido')
    <div class="cabecera"><div><h1>Órdenes de entrega (DO)</h1><div class="sub">La carga que sale de la bodega hacia la aerolínea, con su camión y seguimiento.</div></div></div>
    <form method="GET" class="tarjeta fila">
        <div><label>Número</label><input name="q" value="{{ request('q') }}"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option><option value="borrador" @selected(request('estado') === 'borrador')>borrador</option><option value="despachada" @selected(request('estado') === 'despachada')>despachada</option></select></div>
        <div><button class="boton">Filtrar</button></div>
    </form>
    @if($puede)
        <form method="POST" action="{{ route('aereo.ordenes_entrega.store') }}" class="tarjeta fila">
            @csrf
            <div><label>Custodia</label><select name="metodo_custodia">@foreach($custodias as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select></div>
            <div><label>Sello</label><input name="sello_numero" maxlength="40"></div>
            <div><label>Empresa de transporte</label><input name="empresa" maxlength="120"></div>
            <div><label>Agente MCL</label><input name="agente_mcl" maxlength="120"></div>
            <div><label>Entregado a</label><input name="aceptado_para" maxlength="60"></div>
            <div><button class="boton">Nueva orden</button></div>
        </form>
    @endif
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>DO</th><th>Fecha</th><th>Empresa</th><th>Custodia</th><th>Estado</th><th>Camión</th></tr></thead>
            <tbody>@forelse($ordenes as $o)<tr><td><a href="{{ route('aereo.ordenes_entrega.show', $o->id) }}">{{ $o->numero }}</a></td><td>{{ $o->fecha?->format('d/m/Y H:i') }}</td><td>{{ $o->empresa?->nombre ?: '—' }}</td><td>{{ $custodias[$o->metodo_custodia] ?? $o->metodo_custodia }}</td><td>{{ $o->estado->nombre }}</td><td>{{ $o->seguimiento?->estado->nombre ?? '—' }}</td></tr>@empty<tr><td colspan="6">No hay órdenes.</td></tr>@endforelse</tbody>
        </table>
        {{ $ordenes->links() }}
    </div>
@endsection
