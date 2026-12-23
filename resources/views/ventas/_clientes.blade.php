{{-- VENTAS: ranking de clientes por venta con participacion, acumulado y cobranza (para ver la concentracion). --}}
<div class="tarjeta tabla-wrap">
    <h2>Clientes que más compran</h2>
    <table class="tabla-ventas">
        <thead><tr><th>#</th><th>Cliente</th><th class="num">Ventas</th><th>Participación</th><th class="num">Acumulado</th><th class="num">Pendiente de cobrar</th></tr></thead>
        <tbody>
        @forelse($r['clientes']['top'] as $i => $cl)
            <tr><td>{{ $i + 1 }}</td><td>{{ $cl['cliente'] }}<div class="sub">{{ number_format($cl['n'], 0, ',', '.') }} liquidaciones</div></td>
                <td class="num"><b>{{ $usd($cl['total']) }}</b></td>
                <td><div class="pista"><span class="lv-cliente" style="width: {{ min(100, $cl['pct']) }}%"></span></div><div class="sub">{{ number_format($cl['pct'], 1, ',', '.') }} %</div></td>
                <td class="num">{{ number_format($cl['acum'], 0, ',', '.') }} %</td><td class="num">{{ $usd($cl['pendiente']) }}</td></tr>
        @empty
            <tr><td colspan="6">Sin ventas en el período.</td></tr>
        @endforelse
        @if($r['clientes']['resto_n'])
            <tr class="resto"><td></td><td>Otros {{ $r['clientes']['resto_n'] }} clientes</td><td class="num">{{ $usd($r['clientes']['resto_total']) }}</td><td colspan="3"></td></tr>
        @endif
        </tbody>
    </table>
</div>
