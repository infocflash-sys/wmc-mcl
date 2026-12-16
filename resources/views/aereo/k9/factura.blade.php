{{-- Detalle de una factura K9: lineas con fecha, horas, tarifa y monto. --}}
@extends('layouts.app')
@section('titulo', 'Factura K9 ' . $f->numero)

@section('contenido')
    <div class="cabecera"><div><h1>Factura K9 {{ $f->numero }}</h1><div class="sub">{{ $f->cliente }} · {{ $f->estado->nombre }} · total USD {{ number_format($f->total, 2, ',', '.') }} · <a href="{{ route('aereo.k9.facturas') }}">volver</a></div></div></div>
    <div class="tarjeta tabla-wrap">
        <table>
            <thead><tr><th>#</th><th>Fecha</th><th>Tipo</th><th>Descripción</th><th>Horas</th><th>Tarifa</th><th>Monto</th></tr></thead>
            <tbody>@foreach($f->lineas as $l)<tr><td>{{ $l->numero_linea }}</td><td>{{ $l->fecha?->format('d/m/Y') }}</td><td>{{ $l->tipo }}</td><td>{{ $l->descripcion }}</td><td>{{ $l->cantidad_horas }}</td><td>{{ $l->tarifa }}</td><td>{{ number_format($l->monto, 2, ',', '.') }}</td></tr>@endforeach</tbody>
        </table>
    </div>
@endsection
