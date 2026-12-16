{{-- Facturas del proveedor K9 (solo lectura). --}}
@extends('layouts.app')
@section('titulo', 'Facturas K9')

@section('contenido')
    <div class="cabecera"><div><h1>Facturas del proveedor K9</h1><div class="sub"><a href="{{ route('aereo.k9.index') }}">Volver al plan diario</a></div></div></div>
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>Número</th><th>Fecha</th><th>Período</th><th>Total (USD)</th><th>Lectura</th><th>Estado</th></tr></thead>
            <tbody>@forelse($facturas as $f)<tr class="{{ $f->estaEn('anulada') ? 'anulado' : '' }}"><td><a href="{{ route('aereo.k9.factura', $f->id) }}">{{ $f->numero ?: '(sin número)' }}</a></td><td>{{ $f->fecha?->format('d/m/Y') }}</td><td>{{ $f->periodo_desde?->format('d/m') }} – {{ $f->periodo_hasta?->format('d/m/Y') }}</td><td>{{ number_format($f->total, 2, ',', '.') }}</td><td>{{ $f->resultado_lectura }}</td><td>{{ $f->estado->nombre }}</td></tr>@empty<tr><td colspan="6">No hay facturas.</td></tr>@endforelse</tbody>
        </table>
    </div>
@endsection
