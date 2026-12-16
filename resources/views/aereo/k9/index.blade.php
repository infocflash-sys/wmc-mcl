{{-- Plan diario K9: franjas pedidas al proveedor por dia, con alta y quita (por motivo). --}}
@extends('layouts.app')
@php $puede = auth()->user()->tienePermiso('aereo.k9.modificar'); @endphp
@section('titulo', 'Servicio K9')

@section('contenido')
    <div class="cabecera"><div><h1>Servicio K9</h1><div class="sub">Franjas que se piden cada día al proveedor. <a href="{{ route('aereo.k9.facturas') }}">Ver facturas del proveedor</a></div></div></div>
    <form method="GET" class="tarjeta fila"><div><label>Mes</label><input type="month" name="mes" value="{{ $mes }}"></div><div><button class="boton">Ver</button></div><div class="sub">Total del mes: <b>{{ number_format($horasMes, 2, ',', '.') }} h</b></div></form>
    @if($puede)
        <form method="POST" action="{{ route('aereo.k9.bloque') }}" class="tarjeta fila">
            @csrf
            <div><label>Fecha</label><input type="date" name="fecha" required></div>
            <div><label>Desde</label><input type="time" name="hora_inicio" required></div>
            <div><label>Hasta</label><input type="time" name="hora_fin" required></div>
            <div><label>Tarifa</label><select name="tarifa"><option value="regular">regular</option><option value="adhoc">adhoc (fuera de plan)</option></select></div>
            <div><label>Autoriza (adhoc)</label><input name="autoriza" maxlength="120"></div>
            <div><label>Motivo (adhoc)</label><input name="motivo" maxlength="1000"></div>
            <div><button class="boton">Agregar franja</button></div>
        </form>
    @endif
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Día</th><th>Franjas</th><th>Horas</th></tr></thead>
            <tbody>@forelse($dias as $d)<tr><td>{{ $d->fecha->format('d/m/Y') }}</td>
                <td>@foreach($d->bloques as $b){{ substr($b->hora_inicio, 0, 5) }}–{{ substr($b->hora_fin, 0, 5) }}{{ $b->tarifa === 'adhoc' ? ' (adhoc)' : '' }}
                    @if($puede)<form method="POST" action="{{ route('aereo.k9.quitar', $b->id) }}" class="en-linea">@csrf<input name="motivo" placeholder="Motivo" required minlength="5"><button class="boton secundario">Quitar</button></form>@endif<br>@endforeach</td>
                <td>{{ number_format($d->bloques->sum(fn ($b) => $b->horas()), 2, ',', '.') }}</td></tr>@empty<tr><td colspan="3">Sin días cargados en este mes.</td></tr>@endforelse</tbody>
        </table>
    </div>
@endsection
