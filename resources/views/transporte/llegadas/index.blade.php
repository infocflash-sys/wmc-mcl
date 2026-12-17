{{-- Transporte: llegadas de camiones a la bodega (QR o manual), con filtro por dia y proveedor y marca de duplicada con motivo. --}}
@extends('layouts.app')
@php $opera = auth()->user()->tienePermiso('transporte.llegadas.operar'); @endphp
@section('titulo', 'Llegadas de camiones')

@section('contenido')
    <div class="cabecera"><div><h1>Llegadas de camiones</h1><div class="sub">Registradas por QR (con la distancia a la bodega) o a mano. Una repetida se marca duplicada con motivo.</div></div></div>
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($opera)
        <form method="POST" action="{{ route('transporte.llegadas.store') }}" class="tarjeta fila">@csrf
            <div><label>Día</label><input type="date" name="dia" value="{{ now()->toDateString() }}" required></div><div><label>Hora</label><input type="time" name="hora"></div>
            <div><label>Proveedor</label><select name="proveedor_id"><option value="">—</option>@foreach($proveedores as $p)<option value="{{ $p->id }}">{{ $p->nombre }}</option>@endforeach</select></div>
            <div><label>Equipo</label><select name="equipo"><option value="">—</option><option>bup</option><option>loose</option><option>flat</option></select></div><div><button class="boton">Registrar llegada</button></div></form>
    @endif
    <form method="GET" class="tarjeta fila"><div><label>Día</label><input type="date" name="dia" value="{{ request('dia') }}"></div>
        <div><label>Proveedor</label><select name="proveedor_id"><option value="">Todos</option>@foreach($proveedores as $p)<option value="{{ $p->id }}" @selected(request('proveedor_id') == $p->id)>{{ $p->nombre }}</option>@endforeach</select></div><div><button class="boton">Filtrar</button></div></form>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Día</th><th>Hora</th><th>Proveedor</th><th>Equipo</th><th>Origen</th><th>Distancia (m)</th><th>Estado</th>@if($opera)<th></th>@endif</tr></thead><tbody>
        @forelse($llegadas as $l)
            <tr class="{{ $l->estaEn('duplicada') ? 'anulado' : '' }}"><td>{{ $l->dia->format('d/m/Y') }}</td><td>{{ $l->hora }}</td><td>{{ $l->proveedor?->nombre ?? '—' }}</td><td>{{ $l->equipo }}</td><td>{{ $l->origen }}</td><td>{{ $l->distancia_m }}</td><td>{{ $l->estado->nombre }}{{ $l->motivo ? ' — ' . $l->motivo : '' }}</td>
                @if($opera)<td>@if($l->estaEn('registrada'))<form method="POST" action="{{ route('transporte.llegadas.duplicada', $l->id) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo" required minlength="5" size="14"><button class="boton secundario">Duplicada</button></form>@endif</td>@endif</tr>
        @empty<tr><td colspan="8">No hay llegadas.</td></tr>@endforelse
    </tbody></table>{{ $llegadas->links() }}</div>
@endsection
