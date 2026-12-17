{{-- KPI: tiempos por guia y cliente en un mes (permanencia en bodega y transporte a la aerolinea, en horas). --}}
@extends('layouts.app')
@section('titulo', 'KPI · Tiempos por guía')

@section('contenido')
    <div class="migas"><a href="{{ route('kpi.index') }}">KPI y costos</a> / Tiempos</div>
    <div class="cabecera"><div><h1>Tiempos por guía · {{ $mes }}</h1><div class="sub">Permanencia = ingreso físico → salida de bodega. Transporte = salida → llegada a la aerolínea. Por fecha de ingreso físico. P90: el 90 % de las guías tardó eso o menos.</div></div></div>
    @include('kpi._mes')
    <div class="tarjeta"><h2>Total del mes</h2><p>{{ number_format($t['total']['guias'], 0, ',', '.') }} guías · {{ number_format($t['total']['kilos'], 0, ',', '.') }} kg · permanencia promedio {{ $t['total']['dwell_prom'] ?? '—' }} h · transporte promedio {{ $t['total']['transp_prom'] ?? '—' }} h
        @if($t['franjas']->isNotEmpty())<br>Salidas por franja: @foreach($t['franjas'] as $f => $n){{ $f }} {{ $n }}@if(! $loop->last) · @endif @endforeach @endif</p></div>
    <div class="tarjeta tabla-wrap">
        <table><thead><tr><th>Cliente</th><th>Guías</th><th>Kilos</th><th>Sin salida</th><th>Permanencia prom. h</th><th>P90 h</th><th>Transporte prom. h</th><th>P90 h</th></tr></thead><tbody>
        @forelse($t['clientes'] as $c)
            <tr><td>{{ $c['cliente'] }}</td><td>{{ $c['guias'] }}</td><td>{{ number_format($c['kilos'], 0, ',', '.') }}</td><td>{{ $c['sin_salida'] }}</td><td>{{ $c['dwell_prom'] ?? '—' }}</td><td>{{ $c['dwell_p90'] ?? '—' }}</td><td>{{ $c['transp_prom'] ?? '—' }}</td><td>{{ $c['transp_p90'] ?? '—' }}</td></tr>
        @empty
            <tr><td colspan="8">Sin datos en el mes.</td></tr>
        @endforelse
        </tbody></table>
    </div>
@endsection
