{{-- Informe imprimible del split: esperadas contra leidas, faltantes y eventos rechazados. --}}
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Informe split #{{ $s->id }}</title>
<style>body{font-family:sans-serif;margin:24px;color:#111}table{border-collapse:collapse;width:100%}td,th{border:1px solid #999;padding:4px 8px;text-align:left}.mono{font-family:monospace}</style></head>
<body>
<h1>Informe de split #{{ $s->id }}</h1>
<p>Guía <strong class="mono">{{ $s->guia->awb_normalizado }}</strong> · {{ $s->guia->booking->cliente->nombre }} · manifiesto v{{ $s->manifiesto->version }} · estado {{ $s->estado->nombre }}</p>
<p>Esperadas: <strong>{{ $r['esperadas'] }}</strong> · Leídas: <strong>{{ $r['leidas'] }}</strong> · Faltantes: <strong>{{ count($r['faltantes']) }}</strong> · Duplicadas: {{ $r['duplicadas'] }} · No encontradas: {{ $r['no_encontradas'] }}</p>
<h2>Faltantes</h2>
<p class="mono">{{ $r['faltantes'] ? implode(', ', $r['faltantes']) : 'Ninguna' }}</p>
<h2>Eventos rechazados o retirados</h2>
<table><tr><th>Hora</th><th>Código</th><th>Resultado</th><th>Motivo</th></tr>
@forelse($lecturas as $l)<tr><td>{{ $l->leido_en->format('d/m/Y H:i:s') }}</td><td class="mono">{{ $l->codigo }}</td><td>{{ $l->resultado }}</td><td>{{ $l->motivo }}</td></tr>@empty<tr><td colspan="4">Sin eventos.</td></tr>@endforelse
</table>
</body></html>
