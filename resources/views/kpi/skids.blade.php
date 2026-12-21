{{-- KPI de skids entregados a los clientes por mes. --}}
@extends('layouts.app')
@section('titulo', 'KPI · Skids')

@section('contenido')
    <div class="migas"><a href="{{ route('kpi.index') }}">KPI y costos</a> / Skids entregados</div>
    <div class="cabecera"><div><h1>Skids entregados</h1><div class="sub">Skids y ULD entregados a cada cliente, por mes.</div></div></div>
    @forelse($s['meses'] as $m)
        <div class="tarjeta tabla-wrap"><h2>{{ $m['mes'] }} · {{ $m['skids'] }} skids · {{ $m['ulds'] }} ULD</h2>
            <table><thead><tr><th>Cliente</th><th>Skids</th><th>ULD</th></tr></thead><tbody>
            @foreach($m['clientes'] as $c)<tr><td>{{ $c->cliente_nombre }}</td><td>{{ $c->skids }}</td><td>{{ $c->ulds }}</td></tr>@endforeach
            </tbody></table>
        </div>
    @empty
        <div class="tarjeta">Sin datos.</div>
    @endforelse
@endsection
