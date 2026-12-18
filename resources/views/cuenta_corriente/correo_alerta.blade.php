{{-- Cuerpo del mail de alerta de saldos: regla disparada y tabla con los clientes que la cumplen. --}}
<div style="font-family:Arial,sans-serif;color:#222">
    <h2 style="margin:0 0 6px">Alerta de saldos: {{ $regla->nombre }}</h2>
    <p style="margin:0 0 12px;color:#555">{{ $condicion[0] ?? $regla->condicion }} {{ number_format((float) $regla->umbral, 2, ',', '.') }} {{ $condicion[1] ?? '' }} · {{ now()->format('d/m/Y H:i') }} · importes en USD</p>
    @if($filas->isEmpty())
        <p>Ningún cliente cumple la regla en este momento.</p>
    @else
        <table cellpadding="6" cellspacing="0" style="border-collapse:collapse;border:1px solid #ccc;font-size:13px">
            <tr style="background:#eef2f8"><th align="left">Cliente</th><th align="right">Saldo</th><th align="right">Vencido</th><th align="right">Días de atraso</th><th align="left">Último pago</th></tr>
            @foreach($filas as $f)
                <tr style="border-top:1px solid #ddd"><td>{{ $f['cliente'] }}</td><td align="right">{{ number_format($f['saldo'], 2, ',', '.') }}</td><td align="right">{{ number_format($f['vencido'], 2, ',', '.') }}</td><td align="right">{{ $f['dias_atraso'] }}</td><td>{{ $f['ultimo_pago'] ?: 'Sin pagos' }}</td></tr>
            @endforeach
        </table>
        <p style="color:#555;font-size:12px">Total de los casos: {{ number_format($filas->sum('saldo'), 2, ',', '.') }} USD en saldo, {{ number_format($filas->sum('vencido'), 2, ',', '.') }} USD vencido.</p>
    @endif
    <p style="color:#888;font-size:11px">Aviso automático de WMS MCL. Para cambiar la regla, destinatarios o frecuencia: Cuenta corriente → Alertas de saldo.</p>
</div>
