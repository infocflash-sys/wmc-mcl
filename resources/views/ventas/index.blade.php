{{-- VENTAS: panel general para gerencia. Solo lectura; los calculos y reglas estan en ServicioVentas. --}}
@extends('layouts.app')
@section('titulo', 'Ventas')

@section('contenido')
    @php
        $usd = fn ($v, $d = 0) => 'USD ' . number_format($v, $d, ',', '.');
        $c = $r['comparacion'];
        $rango = ($f['desde'] || $f['hasta']) ? 'Del ' . ($f['desde'] ? \Carbon\Carbon::parse($f['desde'])->format('d/m/Y') : 'inicio') . ' al ' . ($f['hasta'] ? \Carbon\Carbon::parse($f['hasta'])->format('d/m/Y') : 'hoy') : 'Todo el historial';
        $detalleEmitir = collect($r['por_emitir']['lineas'])->map(fn ($l) => $l['etiqueta'] . ' ' . $usd($l['total']) . ' (' . $l['n'] . ')')->implode(' · ');
    @endphp
    <div class="cabecera"><div><h1>Ventas</h1><div class="sub">Lo facturado por la compañía en dólares, por línea de negocio y por cliente.</div></div></div>
    @include('ventas._filtros', ['accion' => route('ventas.index'), 'conLinea' => true])

    <div class="tarjeta ventas-total">
        <div>
            <div class="t">Facturado · {{ $rango }}{{ $f['linea'] ? ' · ' . $fuentes[$f['linea']]['etiqueta'] : '' }}{{ $f['cliente'] ? ' · «' . $f['cliente'] . '»' : '' }}</div>
            <div class="n">{{ $usd($r['total']) }}</div>
            <div class="sub">{{ number_format($r['cantidad'], 0, ',', '.') }} liquidaciones emitidas · {{ $r['clientes']['activos'] }} clientes con ventas · promedio {{ $usd($r['promedio']) }} por {{ $r['granularidad'] === 'dia' ? 'día' : 'mes' }} con ventas</div>
        </div>
        @if($c)
            <div class="variacion {{ ($c['variacion'] ?? 0) >= 0 ? 'sube' : 'baja' }}">
                <div class="t">{{ $c['titulo'] }}</div>
                <div class="v">{{ $c['variacion'] === null ? '—' : (($c['variacion'] >= 0 ? '▲ +' : '▼ ') . number_format($c['variacion'], 1, ',', '.') . ' %') }}</div>
                <div class="sub">{{ $usd($c['actual']) }} contra {{ $usd($c['anterior']) }}</div>
            </div>
        @endif
    </div>

    <div class="grilla g4 kpis-ventas">
        <div class="kpi ok"><span class="ico-c">@include('componentes.icono', ['n' => 'auditoria'])</span><div><div class="n">{{ $usd($r['cobrado']) }}</div><div class="t">Cobrado · {{ number_format($r['pct_cobrado'], 1, ',', '.') }} % de lo vendido</div></div></div>
        <div class="kpi kpi-aviso"><span class="ico-c">@include('componentes.icono', ['n' => 'alerta'])</span><div><div class="n">{{ $usd($r['pendiente']) }}</div><div class="t">Pendiente de cobrar</div></div></div>
        <div class="kpi"><span class="ico-c">@include('componentes.icono', ['n' => 'booking'])</span><div><div class="n">{{ $usd($r['por_emitir']['total']) }}</div><div class="t">Por emitir · {{ $r['por_emitir']['n'] }} borradores</div></div></div>
        <div class="kpi {{ $r['anuladas']['n'] ? 'alerta' : '' }}"><span class="ico-c">@include('componentes.icono', ['n' => 'alerta'])</span><div><div class="n">{{ $usd($r['anuladas']['total']) }}</div><div class="t">Anuladas · {{ $r['anuladas']['n'] }} liquidaciones</div></div></div>
    </div>

    @include('ventas._grafico', ['serie' => $r['serie'], 'gran' => $r['granularidad']])

    <div class="grilla g-lateral">
        @include('ventas._clientes')
        @include('ventas._lineas')
    </div>

    <div class="tarjeta nota-ventas">
        <b>Cómo leer este panel.</b> Una venta es una liquidación emitida; los borradores se muestran aparte como «por emitir» y las anuladas no suman. Todo está en dólares.
        <b>Cobrado y pendiente.</b> El pendiente es lo vendido menos lo cobrado. Avianca / Tampa y almacén no registran cobranza, y a la carga aérea todavía no se le cargó ningún cobro: en esas líneas el pendiente es todo lo vendido y no significa deuda confirmada.
        «Por emitir» es la cartera de borradores de hoy, sin importar el rango elegido{{ $detalleEmitir ? ': ' . $detalleEmitir : '' }}. No cuenta como venta hasta emitirse.
        @if($r['otras_monedas'])<b class="alerta-moneda">Hay {{ $r['otras_monedas'] }} liquidaciones en otra moneda que no se incluyen en estas cifras.</b>@endif
    </div>
@endsection
