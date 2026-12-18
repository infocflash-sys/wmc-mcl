{{-- PDF del saldo de todos los clientes (hoja A4 vertical): mismas columnas y datos que la pantalla. --}}
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:9px;color:#111} h1{font-size:15px;margin:0} .sub{color:#555;margin-bottom:8px}
table{width:100%;border-collapse:collapse} th{background:#e8edf2;text-align:left;border-bottom:1px solid #999;padding:3px} td{padding:3px;border-bottom:1px solid #ddd} .n{text-align:right}
</style></head><body>
<h1>Saldo de clientes</h1>
<div class="sub">Moneda {{ $moneda }} · al {{ ($f['hasta'] ?? null) ?: now()->format('Y-m-d') }}</div>
<table><thead><tr><th>Cliente</th><th class="n">Debe</th><th class="n">Haber</th><th class="n">Saldo</th><th class="n">Vencido</th><th>Último mov.</th></tr></thead><tbody>
@foreach($saldos as $s)
<tr><td>{{ $s['cliente'] }}</td><td class="n">{{ number_format($s['debe'], 2, ',', '.') }}</td><td class="n">{{ number_format($s['haber'], 2, ',', '.') }}</td><td class="n">{{ number_format($s['saldo'], 2, ',', '.') }}</td><td class="n">{{ number_format($s['vencido'], 2, ',', '.') }}</td><td>{{ $s['ultimo'] }}</td></tr>
@endforeach
<tr><td><b>Total</b></td><td class="n"><b>{{ number_format($saldos->sum('debe'), 2, ',', '.') }}</b></td><td class="n"><b>{{ number_format($saldos->sum('haber'), 2, ',', '.') }}</b></td><td class="n"><b>{{ number_format($saldos->sum('saldo'), 2, ',', '.') }}</b></td><td class="n"><b>{{ number_format($saldos->sum('vencido'), 2, ',', '.') }}</b></td><td></td></tr>
</tbody></table></body></html>
