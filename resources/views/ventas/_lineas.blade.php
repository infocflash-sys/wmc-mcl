{{-- VENTAS: cuadro por linea de negocio. Cada linea es un enlace a su desglose de clientes. Indica cobrado, pendiente y si la linea registra cobranza. --}}
<div class="tarjeta">
    <h2>Por línea de negocio</h2>
    @foreach($r['lineas'] as $l)
        <a class="linea-neg" href="{{ route('ventas.linea', ['linea' => $l['clave']] + $consulta) }}">
            <div class="cab"><span><i class="lv-{{ $l['clave'] }}"></i>{{ $l['etiqueta'] }}</span><b>{{ $usd($l['total']) }}</b></div>
            <div class="pista"><span class="lv-{{ $l['clave'] }}" style="width: {{ min(100, $l['pct']) }}%"></span></div>
            <div class="sub">{{ number_format($l['pct'], 1, ',', '.') }} % · {{ number_format($l['n'], 0, ',', '.') }} liquidaciones · {{ $l['clientes'] }} clientes</div>
            <div class="cobro">
                <span>Cobrado {{ $usd($l['cobrado']) }}</span><span>Pendiente {{ $usd($l['pendiente']) }}</span>
                <em class="cobranza-{{ $l['cobranza'] }}">{{ ['registrada' => 'Cobranza registrada', 'sin_cobros' => 'Sin cobros cargados', 'no_registra' => 'No registra cobranza'][$l['cobranza']] }}</em>
            </div>
            <div class="ver-detalle">Ver clientes de esta línea →</div>
        </a>
    @endforeach
</div>
