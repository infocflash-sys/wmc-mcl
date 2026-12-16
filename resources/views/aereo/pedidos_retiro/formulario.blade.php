{{-- Alta y edicion de un pedido de retiro del cliente (siempre ligado a un booking). --}}
@extends('layouts.app')
@php $editar = $pedido->exists; @endphp
@section('titulo', $editar ? 'Editar pedido de retiro' : 'Nuevo pedido de retiro')

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.pedidos_retiro.index') }}">Pedidos de retiro</a> / {{ $editar ? 'Editar' : 'Nuevo' }}</div>
    <div class="cabecera"><div><h1>{{ $editar ? 'Editar pedido de retiro' : 'Nuevo pedido de retiro' }}</h1><div class="sub">{{ $booking->cliente->nombre }} · booking #{{ $booking->id }}</div></div></div>
    <form method="POST" class="tarjeta" action="{{ $editar ? route('aereo.pedidos_retiro.update', $pedido->id) : route('aereo.pedidos_retiro.store') }}">
        @csrf
        @if($editar) @method('PUT') @else <input type="hidden" name="booking_id" value="{{ $booking->id }}"> @endif
        <div class="fila">
            <div>@include('componentes.campo', ['nombre' => 'aerolinea_texto', 'etiqueta' => 'Aerolínea', 'valor' => $pedido->aerolinea_texto, 'attrs' => 'maxlength="80"'])</div>
            <div>@include('componentes.campo', ['nombre' => 'ubicacion_retiro', 'etiqueta' => 'Retirar en', 'valor' => $pedido->ubicacion_retiro, 'ayuda' => 'Handler o bodega: WFS, LATAM…', 'attrs' => 'maxlength="160"'])</div>
        </div>
        <div class="fila">
            <div>@include('componentes.campo', ['nombre' => 'listo_desde', 'etiqueta' => 'Carga lista desde', 'tipo' => 'date', 'valor' => $pedido->listo_desde?->format('Y-m-d')])</div>
            <div>@include('componentes.campo', ['nombre' => 'ultimo_dia_libre', 'etiqueta' => 'Último día libre', 'tipo' => 'date', 'valor' => $pedido->ultimo_dia_libre?->format('Y-m-d'), 'ayuda' => 'Después de esta fecha hay costo de almacenaje'])</div>
        </div>
        <div class="fila">
            <div>@include('componentes.campo', ['nombre' => 'contacto', 'etiqueta' => 'Contacto', 'valor' => $pedido->contacto, 'attrs' => 'maxlength="120"'])</div>
            <div>@include('componentes.campo', ['nombre' => 'telefono', 'etiqueta' => 'Teléfono', 'valor' => $pedido->telefono, 'attrs' => 'maxlength="40"'])</div>
        </div>
        <label>Notas</label><textarea name="notas" maxlength="2000">{{ old('notas', $pedido->notas) }}</textarea>
        <p style="margin-top:20px" class="acciones"><button class="btn" type="submit">Guardar</button><a class="btn secundario" href="{{ $editar ? route('aereo.pedidos_retiro.show', $pedido->id) : route('aereo.bookings.show', $booking->id) }}">Cancelar</a></p>
    </form>
@endsection
