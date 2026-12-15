{{-- Alta y edicion de un booking (vuelo, cliente, tipo, referencia). La edicion solo permite referencia y observaciones: el resto se corrige con Correccion controlada. --}}
@extends('layouts.app')
@section('titulo', $booking->exists ? 'Editar booking' : 'Nuevo booking')

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.bookings.index') }}">Bookings</a> / {{ $booking->exists ? 'Editar #' . $booking->id : 'Nuevo' }}</div>
    <div class="cabecera"><h1>{{ $booking->exists ? 'Editar booking #' . $booking->id : 'Nuevo booking' }}</h1></div>

    <form method="POST" class="tarjeta" action="{{ $booking->exists ? route('aereo.bookings.update', $booking->id) : route('aereo.bookings.store') }}">
        @csrf
        @if($booking->exists) @method('PUT') @endif

        @if($booking->exists)
            <p class="suave">Vuelo, cliente y tipo definen la identidad del booking y no se modifican. Solo referencia y observaciones.</p>
        @else
            <label>Vuelo *</label>
            <select name="vuelo_id" required>
                <option value="">Elegir…</option>
                @foreach($vuelos as $v)<option value="{{ $v->id }}" @selected(old('vuelo_id', $booking->vuelo_id) == $v->id)>{{ $v->numero_vuelo }} · {{ $v->origen->codigo_iata }}→{{ $v->destino->codigo_iata }} · {{ $v->salidaLocal()->format('d/m/Y H:i') }}</option>@endforeach
            </select>
            @error('vuelo_id')<div class="error-campo">{{ $message }}</div>@enderror
            <div class="fila">
                <div>
                    <label>Cliente *</label>
                    <select name="cliente_id" required><option value="">Elegir…</option>@foreach($clientes as $c)<option value="{{ $c->id }}" @selected(old('cliente_id') == $c->id)>{{ $c->nombre }}</option>@endforeach</select>
                    @error('cliente_id')<div class="error-campo">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label>Tipo de booking *</label>
                    <select name="tipo_booking_id" required><option value="">Elegir…</option>@foreach($tipos as $t)<option value="{{ $t->id }}" @selected(old('tipo_booking_id') == $t->id)>{{ $t->nombre }}{{ $t->requiere_recepcion ? '' : ' (sin recepción física)' }}</option>@endforeach</select>
                    @error('tipo_booking_id')<div class="error-campo">{{ $message }}</div>@enderror
                </div>
            </div>
        @endif

        @include('componentes.campo', ['nombre' => 'referencia', 'etiqueta' => 'Referencia del cliente', 'valor' => $booking->referencia, 'attrs' => 'maxlength="60"'])
        <label for="observaciones">Observaciones</label>
        <textarea id="observaciones" name="observaciones" maxlength="2000">{{ old('observaciones', $booking->observaciones) }}</textarea>

        <p style="margin-top:20px" class="acciones">
            <button class="btn" type="submit">{{ $booking->exists ? 'Guardar cambios' : 'Crear booking' }}</button>
            <a class="btn secundario" href="{{ $booking->exists ? route('aereo.bookings.show', $booking->id) : route('aereo.bookings.index') }}">Cancelar</a>
        </p>
    </form>
@endsection
