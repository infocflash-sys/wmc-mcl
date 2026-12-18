{{-- Composición del saldo de un cliente: solo lo que sigue abierto (facturas con importe pendiente y pagos a cuenta); lo cancelado al 100 % no aparece. --}}
@extends('layouts.app')
@section('titulo', 'Composición del saldo · ' . $cliente->nombre)

@section('contenido')
    <div class="cabecera"><div><h1>Composición del saldo · {{ $cliente->nombre }}</h1><div class="sub">Al día {{ now()->format('d/m/Y') }} · {{ $moneda }}. Lo que ya está cancelado al 100 % entre facturas, recibos y notas de crédito no se muestra.</div></div>
        <div class="acciones"><a class="btn secundario" href="{{ route('cuenta_corriente.show', $cliente->id) }}">Cuenta corriente</a>
            @if(auth()->user()->tienePermiso('cuenta_corriente.exportar'))<a class="btn secundario" href="{{ route('cuenta_corriente.composicion_exportar', [$cliente->id, 'xlsx']) }}">Excel</a> <a class="btn secundario" href="{{ route('cuenta_corriente.composicion_exportar', [$cliente->id, 'pdf']) }}">PDF</a>@endif</div></div>
    <div class="tarjeta fila"><div><b>Facturas abiertas</b><br>{{ number_format($c['abiertas']->sum('pendiente'), 2, ',', '.') }}</div><div><b>Pagos a cuenta</b><br>{{ number_format($c['a_cuenta']->sum('monto'), 2, ',', '.') }}</div><div><b>Saldo</b><br>{{ number_format($c['total'], 2, ',', '.') }}</div></div>
    @if(abs($c['diferencia']) > 0.005)<div class="aviso error">Control: el saldo del libro ({{ number_format($c['saldo_libro'], 2, ',', '.') }}) difiere de esta composición en {{ number_format($c['diferencia'], 2, ',', '.') }}. Revise la cuenta corriente.</div>@endif
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Factura</th><th>Fecha</th><th>Vence</th><th>Detalle</th><th class="num">Total</th><th class="num">Pendiente</th><th class="num">Días de atraso</th></tr></thead><tbody>
    @forelse($c['abiertas'] as $f)
        <tr><td>@if($f['liquidacion_id'])<a href="{{ route('aereo.liquidaciones.show', $f['liquidacion_id']) }}">{{ $f['numero'] }}</a>@else{{ $f['numero'] }}@endif</td><td>{{ $f['fecha'] }}</td><td>{{ $f['vence'] }}</td><td>{{ $f['origen'] }}</td>
            <td class="num">{{ number_format($f['total'], 2, ',', '.') }}</td><td class="num"><b>{{ number_format($f['pendiente'], 2, ',', '.') }}</b></td><td class="num">{{ $f['dias_atraso'] ?: '' }}</td></tr>
    @empty
        <tr><td colspan="7">No hay facturas abiertas.</td></tr>
    @endforelse
    @foreach($c['a_cuenta'] as $r)
        <tr><td><a href="{{ route('cuenta_corriente.recibos.show', $r['recibo_id']) }}">Recibo {{ $r['numero'] }}</a></td><td>{{ $r['fecha'] }}</td><td></td><td>Pago a cuenta (sin imputar a facturas)</td><td></td><td class="num"><b>-{{ number_format($r['monto'], 2, ',', '.') }}</b></td><td></td></tr>
    @endforeach
    <tr><td colspan="5"><b>Saldo</b></td><td class="num"><b>{{ number_format($c['total'], 2, ',', '.') }}</b></td><td></td></tr>
    </tbody></table></div>
@endsection
