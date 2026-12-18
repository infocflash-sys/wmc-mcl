{{-- Cuenta corriente: saldo de todos los clientes (Debe, Haber, Saldo, Vencido) con acceso al detalle de cada uno y exportacion a Excel y PDF. --}}
@extends('layouts.app')
@section('titulo', 'Cuenta corriente')

@section('contenido')
    <div class="cabecera"><div><h1>Cuenta corriente de clientes</h1><div class="sub">Saldo por cliente en {{ $moneda }}. Entre al detalle para ver la bitácora de facturas, recibos y notas de crédito.</div></div>
        @if(auth()->user()->tienePermiso('cuenta_corriente.exportar'))
            <div class="acciones"><a class="btn secundario" href="{{ route('cuenta_corriente.exportar_saldos', ['xlsx'] + request()->query()) }}">Excel</a> <a class="btn secundario" href="{{ route('cuenta_corriente.exportar_saldos', ['pdf'] + request()->query()) }}">PDF</a></div>
        @endif
    </div>
    <form method="GET" class="tarjeta filtros">
        <div><label>Cliente</label><input type="text" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Nombre"></div>
        <div><label>Saldo al</label><input type="date" name="hasta" value="{{ $f['hasta'] ?? '' }}"></div>
        <div style="flex:0"><button class="btn" type="submit">Filtrar</button></div>
    </form>
    <div class="tarjeta fila"><div><b>Debe</b><br>{{ number_format($saldos->sum('debe'), 2, ',', '.') }}</div><div><b>Haber</b><br>{{ number_format($saldos->sum('haber'), 2, ',', '.') }}</div><div><b>Saldo</b><br>{{ number_format($saldos->sum('saldo'), 2, ',', '.') }}</div><div><b>Vencido</b><br>{{ number_format($saldos->sum('vencido'), 2, ',', '.') }}</div></div>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Cliente</th><th class="num">Debe</th><th class="num">Haber</th><th class="num">Saldo</th><th class="num">Vencido</th><th>Último movimiento</th><th></th></tr></thead><tbody>
        @forelse($saldos as $s)
            <tr><td>{{ $s['cliente'] }}</td><td class="num">{{ number_format($s['debe'], 2, ',', '.') }}</td><td class="num">{{ number_format($s['haber'], 2, ',', '.') }}</td><td class="num"><b>{{ number_format($s['saldo'], 2, ',', '.') }}</b></td><td class="num">{{ number_format($s['vencido'], 2, ',', '.') }}</td><td>{{ $s['ultimo'] }}</td>
                <td><a class="btn chico" href="{{ route('cuenta_corriente.show', $s['cliente_id']) }}">Ver detalle</a></td></tr>
        @empty
            <tr><td colspan="7">No hay clientes con comprobantes.</td></tr>
        @endforelse
    </tbody></table></div>
@endsection
