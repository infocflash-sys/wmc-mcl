{{-- Avianca / Tampa: lista de vuelos de handling con filtros y alta. --}}
@extends('layouts.app')
@php $opera = auth()->user()->tienePermiso('avianca.operacion.operar'); @endphp
@section('titulo', 'Vuelos de handling')

@section('contenido')
    <div class="cabecera"><div><h1>Vuelos de handling</h1><div class="sub">Vuelos de Avianca/Tampa Cargo con sus guías y etiquetas de pallet. Solo los vuelos despachados se liquidan.</div></div></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    <form method="GET" class="tarjeta fila">
        <div><label>Vuelo</label><input name="q" value="{{ request('q') }}" size="8"></div>
        <div><label>Estado</label><select name="estado"><option value="">Todos</option>@foreach(['abierto', 'despachado', 'cancelado'] as $e)<option @selected(request('estado') === $e)>{{ $e }}</option>@endforeach</select></div>
        <div><label>Salida desde</label><input type="date" name="desde" value="{{ request('desde') }}"></div><div><label>hasta</label><input type="date" name="hasta" value="{{ request('hasta') }}"></div>
        <div><button class="boton">Filtrar</button></div>
    </form>
    @if($opera)
        <form method="POST" action="{{ route('avianca.vuelos.store') }}" class="tarjeta fila">@csrf
            <div><label>Número de vuelo</label><input name="numero_vuelo" required maxlength="20" size="8"></div>
            <div><label>Salida (hora local)</label><input type="datetime-local" name="salida_en" required></div>
            <div><label>Origen</label><input name="origen" maxlength="3" size="3" value="MIA"></div><div><label>Destino</label><input name="destino" maxlength="3" size="3"></div>
            <div><button class="boton">Crear vuelo</button></div>
        </form>
    @endif
    <div class="tarjeta tabla-wrap">
        <table><thead><tr><th>Vuelo</th><th>Salida</th><th>Ruta</th><th>Guías</th><th>Kilos brutos</th><th>Estado</th></tr></thead><tbody>
        @forelse($vuelos as $v)
            <tr class="{{ $v->estaEn('cancelado') ? 'anulado' : '' }}"><td><a href="{{ route('avianca.vuelos.show', $v->id) }}">{{ $v->numero_vuelo }}</a></td><td>{{ $v->salida_en?->format('d/m/Y H:i') }}</td>
                <td>{{ $v->origen }} → {{ $v->destino ?: '—' }}</td><td>{{ $v->guias_count }}</td><td>{{ number_format((float) $v->guias_sum_peso_bruto_kg, 0, ',', '.') }}</td><td>{{ $v->estado->nombre }}</td></tr>
        @empty
            <tr><td colspan="6">No hay vuelos.</td></tr>
        @endforelse
        </tbody></table>
        {{ $vuelos->links() }}
    </div>
@endsection
