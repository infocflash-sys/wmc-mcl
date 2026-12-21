{{-- KPI de posiciones: ULD/pallets armados de un mes (por fecha de vuelo), por cliente, tipo de elemento y destino. --}}
@extends('layouts.app')
@section('titulo', 'KPI · Posiciones')

@section('contenido')
    <div class="migas"><a href="{{ route('kpi.index') }}">KPI y costos</a> / Posiciones</div>
    <div class="cabecera"><div><h1>Posiciones · {{ $mes }}</h1><div class="sub">Una posición es un ULD o pallet de un vuelo con sus AWB y kilos.</div></div></div>
    @include('kpi._mes')
    <div class="tarjeta"><h2>{{ $p['total']['posiciones'] }} posiciones · {{ $p['total']['awbs'] }} AWB · {{ number_format($p['total']['piezas'], 0, ',', '.') }} piezas</h2>
        <p>Kilos brutos {{ number_format($p['total']['gross'], 0, ',', '.') }} · cobrables {{ number_format($p['total']['chw'], 0, ',', '.') }} · promedio por posición <b>{{ $p['total']['kg_por_posicion'] !== null ? number_format($p['total']['kg_por_posicion'], 0, ',', '.') . ' kg' : '—' }}</b></p></div>
    @foreach(['clientes' => 'Por cliente', 'tipos' => 'Por tipo de elemento', 'destinos' => 'Por destino'] as $clave => $titulo)
        <div class="tarjeta tabla-wrap"><h2>{{ $titulo }}</h2>
            <table><thead><tr><th>{{ $titulo }}</th><th>Posiciones</th><th>AWB</th><th>Piezas</th><th>Kg brutos</th><th>Kg cobrables</th><th>Kg por posición</th></tr></thead><tbody>
            @forelse($p[$clave] as $f)
                <tr><td>{{ $f['nombre'] }}</td><td>{{ $f['posiciones'] }}</td><td>{{ $f['awbs'] }}</td><td>{{ number_format($f['piezas'], 0, ',', '.') }}</td><td>{{ number_format($f['gross'], 0, ',', '.') }}</td><td>{{ number_format($f['chw'], 0, ',', '.') }}</td><td>{{ $f['kg_por_posicion'] !== null ? number_format($f['kg_por_posicion'], 0, ',', '.') : '—' }}</td></tr>
            @empty
                <tr><td colspan="7">Sin datos en el mes.</td></tr>
            @endforelse
            </tbody></table>
        </div>
    @endforeach
@endsection
