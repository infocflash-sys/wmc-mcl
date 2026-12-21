{{-- Ficha de un correo de screening: datos, lineas con su resultado y acciones de resolucion manual para las pendientes. --}}
@extends('layouts.app')
@php $gestiona = auth()->user()->tienePermiso('aereo.screening_correos.gestionar'); @endphp
@section('titulo', 'Correo de screening #' . $correo->id)

@section('contenido')
    <div class="migas"><a href="{{ route('aereo.screening_correos.index') }}">Correos de screening</a> / #{{ $correo->id }}</div>
    <div class="cabecera"><div>
        <h1>{{ $correo->asunto }} <span class="etiqueta {{ $correo->estado->codigo }}">{{ $correo->estado->nombre }}</span></h1>
        <div class="sub">{{ $correo->recibido_en?->format('d/m/Y H:i') }} · Formato {{ $correo->formato ? strtoupper($correo->formato) : '—' }} · Operador: {{ $correo->operador ?: '—' }} · Representante MCL: {{ $correo->representante_mcl ?: '—' }}</div>
    </div></div>

    @if($correo->estaEn('sin_awb') && $gestiona)
        <form method="POST" class="tarjeta" action="{{ route('aereo.screening_correos.descartar_correo', $correo->id) }}">
            @csrf
            <p>No se encontró ninguna línea de AWB en este correo. Si no es un certificado, descártelo.</p>
            @include('componentes.campo', ['nombre' => 'motivo', 'etiqueta' => 'Motivo', 'requerido' => true])
            <p><button class="btn" type="submit">Descartar correo</button></p>
        </form>
    @endif

    <div class="tarjeta tabla-wrap" style="margin-top:16px">
        <table>
            <thead><tr><th>#</th><th>AWB</th><th>ULD</th><th>Piezas</th><th>Booking</th><th>Vía</th><th>Estado</th><th>Detalle / acciones</th></tr></thead>
            <tbody>
            @foreach($correo->lineas as $l)
                <tr>
                    <td>{{ $l->numero }}</td>
                    <td>{{ substr($l->awb, 0, 3) }}-{{ substr($l->awb, 3) }} @unless($l->awb_valido)<span class="etiqueta error" title="Dígito verificador incorrecto">dígito</span>@endunless</td>
                    <td>{{ $l->uld ?: '—' }}</td><td>{{ $l->piezas }}</td>
                    <td>@if($l->booking_id)<a href="{{ route('aereo.bookings.show', $l->booking_id) }}">#{{ $l->booking_id }}</a>@else — @endif</td>
                    <td>{{ $l->metodo ?: '—' }}</td>
                    <td><span class="etiqueta {{ $l->estado->codigo }}">{{ $l->estado->nombre }}</span></td>
                    <td>
                        {{ $l->motivo }} @if($l->sugerencia)<div class="suave">Parecidos: {{ $l->sugerencia }}</div>@endif
                        @if($l->abierta() && $gestiona)
                            <form method="POST" action="{{ route('aereo.screening_correos.reintentar', $l->id) }}" style="display:inline">@csrf<button class="btn secundario" type="submit">Reintentar</button></form>
                            <form method="POST" action="{{ route('aereo.screening_correos.resolver', $l->id) }}">
                                @csrf
                                <input type="number" name="booking_id" min="1" placeholder="Booking #" required style="width:110px">
                                <input type="text" name="motivo" placeholder="Motivo" required maxlength="200">
                                <button class="btn" type="submit">Aplicar a este booking</button>
                            </form>
                            <form method="POST" action="{{ route('aereo.screening_correos.descartar', $l->id) }}">
                                @csrf
                                <input type="text" name="motivo" placeholder="Motivo para descartar" required maxlength="200">
                                <button class="btn secundario" type="submit">Descartar</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
