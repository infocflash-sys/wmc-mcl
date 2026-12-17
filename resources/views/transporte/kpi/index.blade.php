{{-- Transporte: KPI de entregas y recogidas por mes y proveedor (lectura del volcado de la referencia; el costo es el estimado por ella). --}}
@extends('layouts.app')
@section('titulo', 'KPI de transporte')

@section('contenido')
    <div class="cabecera"><div><h1>KPI de transporte</h1><div class="sub">Desde 2026-10-01. El costo estimado es el que calculó la plataforma de referencia con su tarifa; aquí no se recalcula.</div></div></div>
    <div class="tarjeta tabla-wrap"><h2>Entregas a la aerolínea</h2><table><thead><tr><th>Mes</th><th>Proveedor</th><th>Entregas</th><th>ULD</th><th>Kg</th><th>Fuera de horario</th><th>Costo est. USD</th></tr></thead><tbody>
        @foreach($entregas as $e)<tr><td>{{ $e->mes }}</td><td>{{ $e->proveedor ?: '—' }}</td><td>{{ $e->n }}</td><td>{{ (int) $e->ulds }}</td><td>{{ number_format((float) $e->kg, 0, ',', '.') }}</td><td>{{ (int) $e->fuera }}</td><td>{{ number_format((float) $e->costo, 2, ',', '.') }}</td></tr>@endforeach
    </tbody></table></div>
    <div class="tarjeta tabla-wrap"><h2>Recogidas</h2><table><thead><tr><th>Mes</th><th>Proveedor</th><th>Recogidas</th><th>Kg</th><th>Costo est. USD</th></tr></thead><tbody>
        @foreach($recogidas as $e)<tr><td>{{ $e->mes }}</td><td>{{ $e->proveedor ?: '—' }}</td><td>{{ $e->n }}</td><td>{{ number_format((float) $e->kg, 0, ',', '.') }}</td><td>{{ number_format((float) $e->costo, 2, ',', '.') }}</td></tr>@endforeach
    </tbody></table></div>
@endsection
