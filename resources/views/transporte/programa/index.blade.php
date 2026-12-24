{{-- Transporte: programa de camiones del dia (pedir, enviar, llegadas contra lo pedido, turnos y avisos). Horas de Miami. --}}
@extends('layouts.app')
@php $opera = auth()->user()->tienePermiso('transporte.programa.operar'); $ahora = \App\Modulos\Transporte\Servicios\ServicioPrograma::hoy(); @endphp
@section('titulo', 'Programa de camiones')

@section('contenido')
    <div class="cabecera"><div><h1>Programa de camiones</h1><div class="sub">Camiones pedidos al proveedor para el día, su llegada y el turno real. Horas de Miami.</div></div></div>
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($errors->any())<div class="aviso error">{{ $errors->first() }}</div>@endif
    @if($texto)<div class="tarjeta"><h2>Texto para el proveedor</h2><pre style="white-space:pre-wrap">{{ $texto }}</pre></div>@endif

    <form method="GET" class="tarjeta fila"><div><label>Día</label><input type="date" name="dia" value="{{ $dia }}"></div><div><button class="boton">Ver</button></div></form>

    @foreach($avisos as $a)<div class="aviso {{ $a->estaEn('emitido') ? 'error' : 'ok' }}">{{ $a->texto }}</div>@endforeach
    @if($sinLigar)<div class="aviso">{{ $sinLigar }} llegada(s) del día sin camión asignado: se unen solas al camión libre del mismo proveedor con la hora más cercana.</div>@endif

    @if($opera && $dia >= $ahora)
        <form method="POST" action="{{ route('transporte.programa.agregar') }}" class="tarjeta fila">@csrf<input type="hidden" name="dia" value="{{ $dia }}">
            <div><label>Hora</label><input type="time" name="hora" required></div>
            <div><label>Equipo</label><select name="equipo">@foreach($equipos as $k => $n)<option value="{{ $k }}">{{ $n }}</option>@endforeach</select></div>
            <div><label>Proveedor</label><select name="proveedor_id" required>@foreach($proveedores as $p)<option value="{{ $p->id }}">{{ $p->nombre }}</option>@endforeach</select></div>
            <div><label>Nota</label><input name="nota" maxlength="120"></div><div><button class="boton">Pedir camión</button></div></form>
    @endif

    <div class="tarjeta tabla-wrap"><h2>Camiones del {{ \Illuminate\Support\Carbon::parse($dia)->format('d/m/Y') }}</h2>
        <table><thead><tr><th>Pedida</th><th>Equipo</th><th>Proveedor</th><th>Llegada</th><th>Turno</th><th></th></tr></thead><tbody>
        @forelse($turnos as $t)
            @php $c = $t['camion']; @endphp
            <tr><td>{{ $c['hora'] }}</td><td>{{ $equipos[$c['equipo']] ?? $c['equipo'] }}</td><td>{{ $proveedores->firstWhere('id', $c['proveedor_id'])?->nombre }}</td>
                <td>@if($t['llegada']){{ $t['llegada']['hora'] }} @if($t['tarde'])<b>(tarde {{ $t['atraso_min'] }} min)</b>@endif @else — @endif</td>
                <td>{{ $t['entra'] }}–{{ $t['sale'] }}</td>
                <td>@if($opera)
                    @unless($t['llegada'])<form method="POST" action="{{ route('transporte.programa.llegada', $c['id']) }}" class="fila">@csrf<input type="time" name="hora"><input name="chofer_nombre" placeholder="Chofer (opcional)" size="12"><button class="boton secundario">Llegó</button></form>@endunless
                    <form method="POST" action="{{ route('transporte.programa.cancelar', $c['id']) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo" required minlength="5" size="12"><button class="boton secundario">Cancelar</button></form>
                @endif</td></tr>
        @empty<tr><td colspan="6">No hay camiones pedidos para este día.</td></tr>@endforelse
        </tbody></table>
    </div>

    @if($opera && $dia >= $ahora && count($turnos))
        <form method="POST" action="{{ route('transporte.programa.enviar') }}" class="tarjeta fila">@csrf<input type="hidden" name="dia" value="{{ $dia }}">
            <div><label>Motivo del cambio (si ya se había enviado)</label><input name="motivo" maxlength="160" size="30"></div><div><button class="boton">Registrar envío al proveedor</button></div></form>
    @endif
    @if($envios->count())<div class="tarjeta"><h2>Envíos del día</h2>@foreach($envios as $e)<div>{{ $e->enviado_en->format('H:i') }} · {{ $e->tipo === 'cambio' ? 'Cambio' : 'Solicitud' }} · {{ $e->camiones }} camiones{{ $e->motivo ? ' · ' . $e->motivo : '' }}</div>@endforeach</div>@endif
@endsection
