{{-- Listado de pedidos de retiro de los clientes: lo mas urgente (ultimo dia libre mas cercano) primero. --}}
@extends('layouts.app')
@section('titulo', 'Pedidos de retiro')

@section('contenido')
    <div class="cabecera"><div><h1>Pedidos de retiro</h1><div class="sub">Lo que los clientes piden retirar en la aerolínea o handler. Después del último día libre se paga almacenaje.</div></div></div>
    <form method="GET" class="tarjeta filtros">
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach($estados as $c => $n)<option value="{{ $c }}" @selected($estado === $c)>{{ $n }}</option>@endforeach</select></div>
        <div style="flex:0"><button class="btn" type="submit">Filtrar</button></div>
    </form>
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Cliente</th><th>Booking</th><th>Retirar en</th><th>Listo desde</th><th>Último día libre</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse($pedidos as $p)
                @php $d = $p->diasParaUltimoDiaLibre(); @endphp
                <tr>
                    <td><a href="{{ route('aereo.pedidos_retiro.show', $p->id) }}">{{ $p->booking->cliente->nombre }}</a></td>
                    <td><a href="{{ route('aereo.bookings.show', $p->booking_id) }}">#{{ $p->booking_id }}</a></td>
                    <td>{{ $p->ubicacion_retiro ?: $p->aerolinea_texto ?: '—' }}</td>
                    <td>{{ $p->listo_desde?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $p->ultimo_dia_libre?->format('d/m/Y') ?? '—' }} @if($p->estaEn('solicitado') && $d !== null)<span class="suave">({{ $d < 0 ? 'vencido hace ' . abs($d) . ' d' : ($d === 0 ? 'vence hoy' : "en $d d") }})</span>@endif</td>
                    <td><span class="etiqueta {{ $p->estado->codigo }}">{{ $p->estado->nombre }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">No hay pedidos.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $pedidos->links() }}
    </div>
@endsection
