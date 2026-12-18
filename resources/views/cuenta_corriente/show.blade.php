{{-- Cuenta corriente de UN cliente: bitacora cronologica de comprobantes con Debe, Haber y Saldo corrido; saldo inicial desde el comienzo o desde una fecha. --}}
@extends('layouts.app')
@section('titulo', 'Cuenta corriente · ' . $cliente->nombre)

@section('contenido')
    <div class="cabecera"><div><h1>{{ $cliente->nombre }}</h1><div class="sub">Cuenta corriente en {{ $moneda }} · {{ ($f['desde'] ?? null) ? 'desde el ' . $f['desde'] : 'desde el inicio de los tiempos' }}{{ ($f['hasta'] ?? null) ? ' hasta el ' . $f['hasta'] : '' }}</div></div>
        <div class="acciones"><a class="btn secundario" href="{{ route('cuenta_corriente.index') }}">Saldo de clientes</a> <a class="btn secundario" href="{{ route('cuenta_corriente.composicion', $cliente->id) }}">Composición del saldo</a>
            @if(auth()->user()->tienePermiso('cuenta_corriente.recibos.emitir'))<a class="btn" href="{{ route('cuenta_corriente.recibos.create', $cliente->id) }}">Registrar recibo</a>@endif
            @if(auth()->user()->tienePermiso('cuenta_corriente.exportar'))
                <a class="btn secundario" href="{{ route('cuenta_corriente.exportar_libro', [$cliente->id, 'xlsx'] + request()->query()) }}">Excel</a> <a class="btn secundario" href="{{ route('cuenta_corriente.exportar_libro', [$cliente->id, 'pdf'] + request()->query()) }}">PDF</a>
            @endif
        </div>
    </div>
    <form method="GET" class="tarjeta filtros">
        <div><label>Desde (vacío = desde el inicio)</label><input type="date" name="desde" value="{{ $f['desde'] ?? '' }}"></div>
        <div><label>Hasta</label><input type="date" name="hasta" value="{{ $f['hasta'] ?? '' }}"></div>
        <div style="flex:0"><button class="btn" type="submit">Ver</button></div>
    </form>
    <div class="tarjeta fila"><div><b>Saldo inicial</b><br>{{ number_format($libro['saldo_inicial'], 2, ',', '.') }}</div><div><b>Debe</b><br>{{ number_format($libro['total_debe'], 2, ',', '.') }}</div><div><b>Haber</b><br>{{ number_format($libro['total_haber'], 2, ',', '.') }}</div><div><b>Saldo final</b><br>{{ number_format($libro['saldo_final'], 2, ',', '.') }}</div></div>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Fecha</th><th>Tipo</th><th>Número</th><th>Detalle</th><th class="num">Debe</th><th class="num">Haber</th><th class="num">Saldo</th></tr></thead><tbody>
        <tr><td>{{ $f['desde'] ?? '' }}</td><td colspan="5"><i>Saldo inicial</i></td><td class="num"><b>{{ number_format($libro['saldo_inicial'], 2, ',', '.') }}</b></td></tr>
        @forelse($libro['filas'] as $m)
            <tr @if($m['anulado']) style="opacity:.55" @endif><td>{{ $m['fecha'] }}</td><td>{{ $m['tipo'] }}</td><td>@if(! empty($m['recibo_id']))<a href="{{ route('cuenta_corriente.recibos.show', $m['recibo_id']) }}">{{ $m['numero'] }}</a>@else{{ $m['numero'] }}@endif</td><td>{{ $m['detalle'] }}</td>
                <td class="num">{{ $m['debe'] ? number_format($m['debe'], 2, ',', '.') : '' }}</td><td class="num">{{ $m['haber'] ? number_format($m['haber'], 2, ',', '.') : '' }}</td><td class="num"><b>{{ number_format($m['saldo'], 2, ',', '.') }}</b></td></tr>
        @empty
            <tr><td colspan="7">Sin comprobantes en el período.</td></tr>
        @endforelse
        <tr><td></td><td colspan="3"><b>Totales</b></td><td class="num"><b>{{ number_format($libro['total_debe'], 2, ',', '.') }}</b></td><td class="num"><b>{{ number_format($libro['total_haber'], 2, ',', '.') }}</b></td><td class="num"><b>{{ number_format($libro['saldo_final'], 2, ',', '.') }}</b></td></tr>
    </tbody></table></div>
@endsection
