{{-- Calculadora de costo estimado de transporte tercerizado: GEO (por viaje) y COT (por semana), con la tarifa vigente en la fecha. --}}
@extends('layouts.app')
@section('titulo', 'Costo estimado de transporte')

@section('contenido')
    <h1>Costo estimado de transporte</h1>
    <form method="GET" class="tarjeta" style="max-width:760px">
        @include('componentes.campo', ['nombre' => 'fecha', 'etiqueta' => 'Fecha (define la tarifa vigente)', 'tipo' => 'date', 'valor' => $fecha->toDateString()])

        <h2>GEO · entrega y recogida @if($geo)<span class="suave">tarifa {{ $geo['_tarifa'] }}</span>@endif</h2>
        @unless($geo)<div class="aviso atencion">No hay tarifa de GEO vigente en esa fecha.</div>@endunless
        @include('componentes.campo', ['nombre' => 'ulds', 'etiqueta' => 'ULD de la entrega', 'tipo' => 'number', 'valor' => request('ulds'), 'attrs' => 'min="0"'])
        @isset($res['entrega'])<p>Entrega: <strong>USD {{ number_format($res['entrega'], 2, ',', '.') }}</strong> (mínimo por viaje USD {{ number_format($geo['minimo_viaje'], 2, ',', '.') }})</p>@endisset
        <label for="lineas">Recogida: una línea por carga, «BUP,kg,unidades» o «LOOSE,kg»</label>
        <textarea id="lineas" name="lineas" rows="4">{{ request('lineas') }}</textarea>
        @isset($res['recogida'])<p>Variable USD {{ number_format($res['recogida']['variable'], 2, ',', '.') }} + ajuste por mínimo USD {{ number_format($res['recogida']['minimo'], 2, ',', '.') }} = <strong>USD {{ number_format($res['recogida']['total'], 2, ',', '.') }}</strong></p>@endisset

        <h2>COT · semana @if($cot)<span class="suave">tarifa {{ $cot['_tarifa'] }}</span>@endif</h2>
        @unless($cot)<div class="aviso atencion">No hay tarifa de COT vigente en esa fecha.</div>@endunless
        <div class="fila">
            @foreach(range(1, 7) as $d)<div><label for="cam{{ $d }}">Camiones día {{ $d }}</label><input type="number" id="cam{{ $d }}" name="camiones[{{ $d }}]" min="0" value="{{ request("camiones.$d") }}"></div>@endforeach
        </div>
        @include('componentes.campo', ['nombre' => 'fuera_horario', 'etiqueta' => 'Viajes fuera de horario', 'tipo' => 'number', 'valor' => request('fuera_horario', 0), 'attrs' => 'min="0"'])
        @isset($res['semana'])
            <p>Fijo USD {{ number_format($res['semana']['fijo'], 2, ',', '.') }} + camiones de más USD {{ number_format($res['semana']['adicionales'], 2, ',', '.') }} − no usados USD {{ number_format(-$res['semana']['no_usados'], 2, ',', '.') }} + fuera de horario USD {{ number_format($res['semana']['fuera_horario'], 2, ',', '.') }} − descuento USD {{ number_format(-$res['semana']['descuento'], 2, ',', '.') }} = <strong>USD {{ number_format($res['semana']['total'], 2, ',', '.') }}</strong></p>
            <div class="ayuda">Regla tomada de la nota de la tarifa (11/11); MCL no calcula el costo de COT por viaje, por eso no pudo contrastarse con datos.</div>
        @endisset
        <p><button class="btn" type="submit">Calcular</button></p>
    </form>
@endsection
