{{-- KPI: metas de kilos por ULD por cliente/aerolinea contra el promedio real. --}}
@extends('layouts.app')
@section('titulo', 'KPI · Metas por ULD')

@section('contenido')
    <div class="migas"><a href="{{ route('kpi.index') }}">KPI y costos</a> / Metas por ULD</div>
    <div class="cabecera"><div><h1>Metas de kilos por ULD</h1><div class="sub">Meta de kilos por tipo de ULD y cubierta (ej. PMC_LD) para cada cliente y aerolínea, y el promedio real cargado de ese cliente en los ULD de ese tipo. Lectura inferida del nombre del campo en la referencia: sin confirmar. El promedio real no separa por aerolínea.</div></div></div>
    @foreach($metas as $m)
        <div class="tarjeta tabla-wrap"><h2>{{ $m['cliente'] }} · {{ $m['aerolinea'] }}</h2>
            <table><thead><tr><th>Tipo_cubierta</th><th>Meta kg</th><th>Real promedio kg</th><th>ULD medidos</th><th>% de la meta</th></tr></thead><tbody>
            @foreach($m['metas'] as $tipo => $x)
                <tr><td>{{ $tipo }}</td><td>{{ number_format($x['meta'], 0, ',', '.') }}</td><td>{{ $x['real'] !== null ? number_format($x['real'], 0, ',', '.') : '—' }}</td><td>{{ $x['ulds'] }}</td>
                    <td>{{ $x['real'] !== null && $x['meta'] > 0 ? number_format(100 * $x['real'] / $x['meta'], 0) . ' %' : '—' }}</td></tr>
            @endforeach
            </tbody></table></div>
    @endforeach
@endsection
