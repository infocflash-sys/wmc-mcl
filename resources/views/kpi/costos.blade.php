{{-- KPI: costos por etapa y por dia de un mes, y costo por kilo producido (valores en USD; la referencia los guarda en centavos). --}}
@extends('layouts.app')
@section('titulo', 'KPI · Costos')

@section('contenido')
    <div class="migas"><a href="{{ route('kpi.index') }}">KPI y costos</a> / Costos</div>
    <div class="cabecera"><div><h1>Costos · {{ $mes }}</h1><div class="sub">Costo de cada etapa de la operación del día y costo por kilo producido (armado).</div></div></div>
    @include('kpi._mes')
    <div class="tarjeta"><h2>Total USD {{ number_format($c['gasto'], 2, ',', '.') }}</h2>
        <p>Kilos documentados {{ number_format($c['kg_doc'], 0, ',', '.') }} · recibidos {{ number_format($c['kg_rec'], 0, ',', '.') }} · producidos {{ number_format($c['kg_producidos'], 0, ',', '.') }} ·
            costo por kilo producido <b>{{ $c['usd_por_kg'] !== null ? 'USD ' . number_format($c['usd_por_kg'], 4, ',', '.') : '—' }}</b></p>
        <p>@foreach($c['etapas'] as $e => $v){{ ucfirst($e) }}: USD {{ number_format($v, 2, ',', '.') }}@if(! $loop->last) · @endif @endforeach</p></div>
    <div class="tarjeta tabla-wrap">
        <table><thead><tr><th>Día</th><th>Kg doc.</th><th>Kg recibidos</th><th>Kg producidos</th><th>Documental</th><th>Recepción</th><th>Producción</th><th>Screening</th><th>Otros</th></tr></thead><tbody>
        @forelse($c['dias'] as $d)
            <tr><td>{{ \Carbon\Carbon::parse($d->dia)->format('d/m') }}</td><td>{{ number_format($d->kg_doc_af + $d->kg_doc_av, 0, ',', '.') }}</td><td>{{ number_format($d->kg_rec_af + $d->kg_rec_av, 0, ',', '.') }}</td>
                <td>{{ number_format($d->kg_prod_af + $d->kg_prod_av, 0, ',', '.') }}</td><td>{{ number_format($d->costo_documental / 100, 2, ',', '.') }}</td><td>{{ number_format($d->costo_recepcion / 100, 2, ',', '.') }}</td>
                <td>{{ number_format($d->costo_produccion / 100, 2, ',', '.') }}</td><td>{{ number_format($d->costo_screening / 100, 2, ',', '.') }}</td><td>{{ number_format(($d->costo_indirecto + $d->costo_otros) / 100, 2, ',', '.') }}</td></tr>
        @empty
            <tr><td colspan="9">Sin datos en el mes.</td></tr>
        @endforelse
        </tbody></table>
    </div>
@endsection
