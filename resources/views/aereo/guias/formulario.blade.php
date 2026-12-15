{{-- Alta y edicion de una guia (AWB) dentro de un booking; valida AWB, piezas y pesos. --}}
@extends('layouts.app')
@section('titulo', $guia->exists ? 'Editar guía' : 'Nueva guía')

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.bookings.show', $booking->id) }}">Booking #{{ $booking->id }}</a> / {{ $guia->exists ? 'Editar guía' : 'Nueva guía' }}</div>
    <div class="cabecera"><div><h1>{{ $guia->exists ? 'Editar guía ' . $guia->awb_normalizado : 'Nueva guía' }}</h1>
        <div class="sub">{{ $booking->cliente->nombre }} · vuelo {{ $booking->vuelo->numero_vuelo }} · {{ $booking->vuelo->aerolinea->nombre }}@if($booking->vuelo->aerolinea->prefijo_awb) (prefijo AWB {{ $booking->vuelo->aerolinea->prefijo_awb }})@endif</div></div></div>

    <form method="POST" class="tarjeta" action="{{ $guia->exists ? route('aereo.guias.update', $guia->id) : route('aereo.guias.store') }}">
        @csrf
        @if($guia->exists) @method('PUT') @else <input type="hidden" name="booking_id" value="{{ $booking->id }}"> @endif

        <div class="fila">
            <div>@include('componentes.campo', ['nombre' => 'awb_normalizado', 'etiqueta' => 'AWB', 'valor' => $guia->awb_normalizado ? substr($guia->awb_normalizado, 0, 3) . '-' . substr($guia->awb_normalizado, 3) : '', 'requerido' => true, 'ayuda' => '11 dígitos: prefijo de la aerolínea + serie de 8 (el último es verificador).', 'attrs' => 'maxlength="12" placeholder="134-12345675" class="mono"'])</div>
            <div>@include('componentes.campo', ['nombre' => 'awb_origen_normalizado', 'etiqueta' => 'AWB del primer tramo', 'valor' => $guia->awb_origen_normalizado, 'ayuda' => 'Opcional: si la carga viene de otra guía.', 'attrs' => 'maxlength="12"'])</div>
        </div>
        <div class="fila">
            <div>@include('componentes.campo', ['nombre' => 'piezas_declaradas', 'etiqueta' => 'Piezas declaradas', 'tipo' => 'number', 'valor' => $guia->piezas_declaradas, 'requerido' => true, 'attrs' => 'min="1"'])</div>
            <div>@include('componentes.campo', ['nombre' => 'peso_bruto_kg', 'etiqueta' => 'Peso bruto (kg)', 'tipo' => 'number', 'valor' => $guia->peso_bruto_kg, 'requerido' => true, 'attrs' => 'step="0.001" min="0.001"'])</div>
            <div>@include('componentes.campo', ['nombre' => 'peso_cobrable_kg', 'etiqueta' => 'Peso cobrable (kg)', 'tipo' => 'number', 'valor' => $guia->peso_cobrable_kg, 'requerido' => true, 'ayuda' => 'Mayor entre bruto y volumétrico. Más de 5× el bruto requiere aprobación.', 'attrs' => 'step="0.001" min="0.001"'])</div>
        </div>
        <label class="check"><input type="checkbox" name="tiene_mercancia_peligrosa" value="1" @checked(old('tiene_mercancia_peligrosa', $guia->tiene_mercancia_peligrosa))> Mercancía peligrosa (DG)</label>
        <label class="check"><input type="checkbox" name="tiene_baterias_litio" value="1" @checked(old('tiene_baterias_litio', $guia->tiene_baterias_litio))> Baterías de litio</label>

        <p style="margin-top:20px" class="acciones">
            <button class="btn" type="submit">{{ $guia->exists ? 'Guardar cambios' : 'Crear guía' }}</button>
            <a class="btn secundario" href="{{ $guia->exists ? route('aereo.guias.show', $guia->id) : route('aereo.bookings.show', $booking->id) }}">Cancelar</a>
        </p>
    </form>
@endsection
