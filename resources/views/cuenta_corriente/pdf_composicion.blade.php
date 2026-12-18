{{-- PDF de la composición del saldo de un cliente (A4 horizontal): mismos datos que la pantalla. --}}
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:9px;color:#111} h1{font-size:15px;margin:0} .sub{color:#555;margin-bottom:8px}
table{width:100%;border-collapse:collapse} th{background:#e8edf2;text-align:left;border-bottom:1px solid #999;padding:3px} td{padding:3px;border-bottom:1px solid #ddd} .n{text-align:right}
</style></head><body>
<h1>Composición del saldo: {{ $cliente->nombre }}</h1>
<div class="sub">Moneda {{ $moneda }} · al {{ now()->format('Y-m-d') }}</div>
<table><thead><tr><th>Factura</th><th>Fecha</th><th>Vence</th><th>Detalle</th><th class="n">Total</th><th class="n">Pendiente</th><th class="n">Días de atraso</th></tr></thead><tbody>
@foreach($c['abiertas'] as $f)
<tr><td>{{ $f['numero'] }}</td><td>{{ $f['fecha'] }}</td><td>{{ $f['vence'] }}</td><td>{{ $f['origen'] }}</td><td class="n">{{ number_format($f['total'], 2, ',', '.') }}</td><td class="n">{{ number_format($f['pendiente'], 2, ',', '.') }}</td><td class="n">{{ $f['dias_atraso'] ?: '' }}</td></tr>
@endforeach
@foreach($c['a_cuenta'] as $r)
<tr><td>Recibo {{ $r['numero'] }}</td><td>{{ $r['fecha'] }}</td><td></td><td>Pago a cuenta</td><td></td><td class="n">-{{ number_format($r['monto'], 2, ',', '.') }}</td><td></td></tr>
@endforeach
<tr><td colspan="5"><b>Saldo</b></td><td class="n"><b>{{ number_format($c['total'], 2, ',', '.') }}</b></td><td></td></tr>
</tbody></table></body></html>
