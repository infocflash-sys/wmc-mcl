{{-- Carga aerea: holds abiertos clasificados por antiguedad (en plazo / vencido / abandonado) para que no queden olvidados. --}}
@extends('layouts.app')
@section('titulo', 'Holds sin resolver')

@section('contenido')
    <div class="cabecera"><div><h1>Holds sin resolver</h1><div class="sub">En plazo: hasta {{ $plazo }} días · vencido: más de {{ $plazo }} · abandonado: más de {{ $abandono }} días desde que se informó.</div></div><a class="boton secundario" href="{{ route('aereo.holds.index') }}">Todos los holds</a></div>
    <div class="tarjeta fila">
        @foreach(['en plazo', 'vencido', 'abandonado'] as $s)<div><b>{{ ucfirst($s) }}</b><br>{{ $resumen[$s] ?? 0 }}</div>@endforeach
    </div>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>#</th><th>Guía</th><th>Cliente</th><th>Vuelo</th><th>Estado</th><th>Días</th><th>Situación</th></tr></thead><tbody>
        @forelse($holds as $h)
            <tr><td><a href="{{ route('aereo.holds.show', $h->id) }}">#{{ $h->id }}</a></td><td class="mono">{{ $h->guia->awb_normalizado }}</td><td>{{ $h->guia->booking->cliente->nombre }}</td><td>{{ $h->guia->booking->vuelo->numero_vuelo }}</td><td>{{ $h->estado->nombre }}</td><td>{{ $h->dias }}</td><td>{{ $h->semaforo }}</td></tr>
        @empty
            <tr><td colspan="7">No hay holds abiertos.</td></tr>
        @endforelse
    </tbody></table></div>
@endsection
