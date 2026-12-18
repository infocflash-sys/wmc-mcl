{{-- Ficha de un despacho en contenedor: recibos, salida (gate out) y cancelacion. --}}
@extends('layouts.app')
@php $opera = auth()->user()->tienePermiso('almacen.despachos.operar'); $reservado = $d->estaEn('reservado'); @endphp
@section('titulo', $d->booking_numero)

@section('contenido')
    <div class="cabecera"><div><h1>{{ $d->booking_numero }}</h1><div class="sub">{{ $d->estado->nombre }} · {{ $d->naviera ?: 'sin naviera' }} · {{ $d->contenedor_tamano ? 'contenedor ' . $d->contenedor_tamano : '' }} {{ $d->contenedor_numero ? '· ' . $d->contenedor_numero : '' }}{{ $d->sello_numero ? ' · sello ' . $d->sello_numero : '' }} · {{ $d->empresa?->nombre ?: 'sin transporte' }}</div></div></div>
    <div class="tarjeta">Totales: <b>{{ $d->total_cantidad }}</b> bultos · <b>{{ number_format($d->total_cbm, 2, ',', '.') }}</b> CBM · <b>{{ number_format($d->total_peso_kg, 0, ',', '.') }}</b> kg{{ $d->salida_en ? ' · salió ' . $d->salida_en->format('d/m/Y H:i') : '' }}{{ $d->motivo_cancelacion ? ' · cancelado: ' . $d->motivo_cancelacion : '' }}</div>
    <div class="tarjeta tabla-wrap">
        <h2>Recibos ({{ $recibos->count() }})</h2>
        <table><thead><tr><th>WR</th><th>Cliente</th><th>PO</th><th>CBM</th><th>Kg</th><th>Estado del recibo</th></tr></thead>
            <tbody>@foreach($recibos as $dr)<tr><td><a href="{{ route('almacen.recibos.show', $dr->recibo_id) }}">{{ $dr->recibo->numero }}</a></td><td>{{ $dr->recibo->cliente->nombre }}</td><td>{{ $dr->recibo->po_numero }}</td><td>{{ number_format($dr->recibo->total_cbm, 2, ',', '.') }}</td><td>{{ number_format($dr->recibo->total_peso_kg, 0, ',', '.') }}</td><td>{{ $dr->recibo->estado->nombre }}</td></tr>@endforeach</tbody></table>
    </div>
    @if($opera && $reservado)
        <form method="POST" action="{{ route('almacen.despachos.salida', $d->id) }}" class="tarjeta fila">@csrf<h2>Salida (gate out)</h2><div><label>Contenedor</label><input name="contenedor_numero" required maxlength="30"></div><div><label>Sello</label><input name="sello_numero" required maxlength="40"></div><div><button class="boton">Registrar salida</button></div></form>
        <form method="POST" action="{{ route('almacen.despachos.cancelar', $d->id) }}" class="tarjeta fila">@csrf<div><label>Motivo de cancelación</label><input name="motivo" required minlength="5"></div><div><button class="boton secundario">Cancelar reserva</button></div></form>
    @endif
    @include('correcciones._enlace', ['entidad' => 'despacho', 'id' => $d->id])
@endsection
