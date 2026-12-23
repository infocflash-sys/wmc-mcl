{{-- VENTAS: panel general para gerencia. Solo lectura; los calculos y reglas estan en ServicioVentas. --}}
@extends('layouts.app')
@section('titulo', 'Ventas')

@section('contenido')
    @php
        $usd = fn ($v, $d = 0) => 'USD ' . number_format($v, $d, ',', '.');
        $c = $r['comparacion'];
        $detalleEmitir = collect($r['por_emitir']['lineas'])->map(fn ($l) => $l['etiqueta'] . ' ' . $usd($l['total']) . ' (' . $l['n'] . ')')->implode(' · ');
        $mesTxt = fn ($m) => \Carbon\Carbon::createFromFormat('Y-m', $m)->locale('es')->isoFormat('MMMM YYYY');
    @endphp
    <div class="cabecera">
        <div><h1>Ventas</h1><div class="sub">Lo facturado por la compañía en dólares, por línea de negocio y por cliente.</div></div>
        <form method="GET" class="filtros-ventas">
            <div><label>Año</label><select name="anio">@foreach($anios as $a)<option value="{{ $a }}" @selected($a === $anio)>{{ $a }}</option>@endforeach<option value="todos" @selected($anio === null)>Todos</option></select></div>
            <div><label>Línea de negocio</label><select name="linea"><option value="">Todas</option>@foreach($fuentes as $k => $f)<option value="{{ $k }}" @selected($k === $linea)>{{ $f['etiqueta'] }}</option>@endforeach</select></div>
            <div><button class="boton">Ver</button></div>
        </form>
    </div>

    <div class="tarjeta ventas-total">
        <div>
            <div class="t">Facturado {{ $anio ?? 'en total' }}{{ $linea ? ' · ' . $fuentes[$linea]['etiqueta'] : '' }}</div>
            <div class="n">{{ $usd($r['total']) }}</div>
            <div class="sub">{{ number_format($r['cantidad'], 0, ',', '.') }} liquidaciones emitidas · {{ $r['clientes']['activos'] }} clientes con ventas</div>
        </div>
        @if($c)
            <div class="variacion {{ ($c['variacion'] ?? 0) >= 0 ? 'sube' : 'baja' }}">
                <div class="t">{{ ucfirst($mesTxt($c['mes'])) }} contra {{ $mesTxt($c['anterior_mes']) }}</div>
                <div class="v">{{ $c['variacion'] === null ? '—' : (($c['variacion'] >= 0 ? '▲ +' : '▼ ') . number_format($c['variacion'], 1, ',', '.') . ' %') }}</div>
                <div class="sub">{{ $usd($c['total']) }} contra {{ $usd($c['anterior']) }}</div>
            </div>
        @endif
    </div>

    <div class="grilla g4 kpis-ventas">
        <div class="kpi"><span class="ico-c">@include('componentes.icono', ['n' => 'auditoria'])</span><div><div class="n">{{ $usd($r['promedio_mensual']) }}</div><div class="t">Promedio por mes con ventas</div></div></div>
        <div class="kpi"><span class="ico-c">@include('componentes.icono', ['n' => 'clientes'])</span><div><div class="n">{{ number_format($r['clientes']['top3_pct'], 0, ',', '.') }} %</div><div class="t">Concentración en 3 clientes</div></div></div>
        <div class="kpi kpi-aviso"><span class="ico-c">@include('componentes.icono', ['n' => 'booking'])</span><div><div class="n">{{ $usd($r['por_emitir']['total']) }}</div><div class="t">Por emitir · {{ $r['por_emitir']['n'] }} borradores</div></div></div>
        <div class="kpi {{ $r['anuladas']['n'] ? 'alerta' : '' }}"><span class="ico-c">@include('componentes.icono', ['n' => 'alerta'])</span><div><div class="n">{{ $usd($r['anuladas']['total']) }}</div><div class="t">Anuladas · {{ $r['anuladas']['n'] }} liquidaciones</div></div></div>
    </div>

    @include('ventas._grafico')

    <div class="grilla g-lateral">
        @include('ventas._clientes')
        <div class="tarjeta">
            <h2>Por línea de negocio</h2>
            @foreach($r['lineas'] as $l)
                <div class="linea-neg"><div class="cab"><span><i class="lv-{{ $l['clave'] }}"></i>{{ $l['etiqueta'] }}</span><b>{{ $usd($l['total']) }}</b></div>
                    <div class="pista"><span class="lv-{{ $l['clave'] }}" style="width: {{ min(100, $l['pct']) }}%"></span></div>
                    <div class="sub">{{ number_format($l['pct'], 1, ',', '.') }} % · {{ number_format($l['n'], 0, ',', '.') }} liquidaciones</div></div>
            @endforeach
            <h2 class="titulo-aparte">Cobranza registrada</h2>
            <p class="cifra-cobrado">{{ $usd($r['cobrado']) }}</p>
            <p class="sub">Solo figura lo cobrado en servicios de bodega y en las liquidaciones aéreas marcadas como cobradas. La plataforma de referencia no registra la cobranza de carga aérea, por eso esta cifra no es la cobranza total de la compañía.</p>
        </div>
    </div>

    <div class="tarjeta nota-ventas">
        <b>Cómo leer este panel.</b> Una venta es una liquidación emitida; los borradores se muestran aparte como «por emitir» y las anuladas no suman. Todo está en dólares.
        @if($r['otras_monedas'])<b class="alerta-moneda">Hay {{ $r['otras_monedas'] }} liquidaciones en otra moneda que no se incluyen en estas cifras.</b>@endif
        «Por emitir» es la cartera de borradores de hoy, sin importar el año elegido{{ $detalleEmitir ? ': ' . $detalleEmitir : '' }}. No cuenta como venta hasta emitirse.
    </div>
@endsection
