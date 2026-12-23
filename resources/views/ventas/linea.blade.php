{{-- VENTAS: desglose de UNA linea de negocio: todos sus clientes con lo vendido, su participacion dentro de la linea, lo cobrado y lo pendiente. --}}
@extends('layouts.app')
@section('titulo', 'Ventas · ' . $d['linea']['etiqueta'])

@section('contenido')
    @php
        $usd = fn ($v, $dec = 0) => 'USD ' . number_format($v, $dec, ',', '.');
        $rango = ($f['desde'] || $f['hasta']) ? 'Del ' . ($f['desde'] ? \Carbon\Carbon::parse($f['desde'])->format('d/m/Y') : 'inicio') . ' al ' . ($f['hasta'] ? \Carbon\Carbon::parse($f['hasta'])->format('d/m/Y') : 'hoy') : 'Todo el historial';
        $f['linea'] = $d['clave'];
        $cob = $d['linea']['cobranza'];
    @endphp
    <div class="migas"><a href="{{ route('ventas.index', $consulta) }}">Ventas</a> / {{ $d['linea']['etiqueta'] }}</div>
    <div class="cabecera"><div><h1>{{ $d['linea']['etiqueta'] }}</h1><div class="sub">Clientes de esta línea de negocio y lo que aporta cada uno · {{ $rango }}.</div></div></div>
    @include('ventas._filtros', ['accion' => route('ventas.linea', $d['clave']), 'conLinea' => false])

    <div class="grilla g4 kpis-ventas">
        <div class="kpi"><span class="ico-c">@include('componentes.icono', ['n' => 'auditoria'])</span><div><div class="n">{{ $usd($d['total']) }}</div><div class="t">Vendido · {{ number_format($d['cantidad'], 0, ',', '.') }} liquidaciones</div></div></div>
        <div class="kpi"><span class="ico-c">@include('componentes.icono', ['n' => 'clientes'])</span><div><div class="n">{{ $d['clientes']['activos'] }}</div><div class="t">Clientes con ventas</div></div></div>
        <div class="kpi ok"><span class="ico-c">@include('componentes.icono', ['n' => 'auditoria'])</span><div><div class="n">{{ $usd($d['cobrado']) }}</div><div class="t">Cobrado</div></div></div>
        <div class="kpi kpi-aviso"><span class="ico-c">@include('componentes.icono', ['n' => 'alerta'])</span><div><div class="n">{{ $usd($d['pendiente']) }}</div><div class="t">Pendiente de cobrar</div></div></div>
    </div>

    @include('ventas._grafico', ['serie' => $d['serie'], 'gran' => $d['granularidad']])

    <div class="tarjeta tabla-wrap">
        <h2>Clientes de {{ $d['linea']['etiqueta'] }}</h2>
        <table class="tabla-ventas">
            <thead><tr><th>#</th><th>Cliente</th><th class="num">Liquidaciones</th><th class="num">Vendido</th><th>Participación en la línea</th><th class="num">Acumulado</th><th class="num">Cobrado</th><th class="num">Pendiente</th></tr></thead>
            <tbody>
            @forelse($d['clientes']['top'] as $i => $cl)
                <tr><td>{{ $i + 1 }}</td><td>{{ $cl['cliente'] }}</td><td class="num">{{ number_format($cl['n'], 0, ',', '.') }}</td><td class="num"><b>{{ $usd($cl['total']) }}</b></td>
                    <td><div class="pista"><span class="lv-{{ $d['clave'] }}" style="width: {{ min(100, $cl['pct']) }}%"></span></div><div class="sub">{{ number_format($cl['pct'], 1, ',', '.') }} %</div></td>
                    <td class="num">{{ number_format($cl['acum'], 0, ',', '.') }} %</td><td class="num">{{ $usd($cl['cobrado']) }}</td><td class="num">{{ $usd($cl['pendiente']) }}</td></tr>
            @empty
                <tr><td colspan="8">Sin ventas en esta línea para el período elegido.</td></tr>
            @endforelse
            </tbody>
            @if($d['clientes']['top']->isNotEmpty())
                <tfoot><tr><th></th><th>Total</th><th class="num">{{ number_format($d['cantidad'], 0, ',', '.') }}</th><th class="num">{{ $usd($d['total']) }}</th><th></th><th></th><th class="num">{{ $usd($d['cobrado']) }}</th><th class="num">{{ $usd($d['pendiente']) }}</th></tr></tfoot>
            @endif
        </table>
    </div>
    <div class="tarjeta nota-ventas">
        @if($cob === 'ninguna')<b>Esta línea no registra cobranza</b> (tampoco la plataforma de referencia): el pendiente es todo lo vendido y no significa deuda confirmada.
        @elseif($cob === 'cobros')<b>Cobranza por cobros cargados contra cada liquidación.</b> Si todavía no se cargó ninguno, el pendiente es todo lo vendido.
        @else<b>Cobranza por estado «pagada»</b> de cada liquidación de servicios de bodega.@endif
    </div>
@endsection
