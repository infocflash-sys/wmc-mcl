{{-- PDF de la cuenta corriente de un cliente (hoja A4 apaisada): mismas columnas y datos que la pantalla. --}}
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:9px;color:#111} h1{font-size:15px;margin:0} .sub{color:#555;margin-bottom:8px}
table{width:100%;border-collapse:collapse} th{background:#e8edf2;text-align:left;border-bottom:1px solid #999;padding:3px} td{padding:3px;border-bottom:1px solid #ddd} .n{text-align:right}
</style></head><body>
<h1>Cuenta corriente: {{ $cliente->nombre }}</h1>
<div class="sub">Moneda {{ $moneda }} · período: {{ ($f['desde'] ?? null) ?: 'desde el inicio' }} al {{ ($f['hasta'] ?? null) ?: 'hoy' }} · emitido el {{ now()->format('d/m/Y H:i') }}</div>
<table><thead><tr><th>Fecha</th><th>Tipo</th><th>Número</th><th>Detalle</th><th class="n">Debe</th><th class="n">Haber</th><th class="n">Saldo</th></tr></thead><tbody>
<tr><td>{{ $f['desde'] ?? '' }}</td><td colspan="5"><i>Saldo inicial</i></td><td class="n"><b>{{ number_format($libro['saldo_inicial'], 2, ',', '.') }}</b></td></tr>
@foreach($libro['filas'] as $m)
<tr><td>{{ $m['fecha'] }}</td><td>{{ $m['tipo'] }}</td><td>{{ $m['numero'] }}</td><td>{{ $m['detalle'] }}</td><td class="n">{{ $m['debe'] ? number_format($m['debe'], 2, ',', '.') : '' }}</td><td class="n">{{ $m['haber'] ? number_format($m['haber'], 2, ',', '.') : '' }}</td><td class="n">{{ number_format($m['saldo'], 2, ',', '.') }}</td></tr>
@endforeach
<tr><td></td><td colspan="3"><b>Totales</b></td><td class="n"><b>{{ number_format($libro['total_debe'], 2, ',', '.') }}</b></td><td class="n"><b>{{ number_format($libro['total_haber'], 2, ',', '.') }}</b></td><td class="n"><b>{{ number_format($libro['saldo_final'], 2, ',', '.') }}</b></td></tr>
</tbody></table></body></html>
