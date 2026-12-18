{{-- Recibo nuevo: medios de pago (hasta 4) e imputación a las facturas abiertas del cliente; lo no imputado queda "a cuenta". --}}
@extends('layouts.app')
@section('titulo', 'Nuevo recibo · ' . $cliente->nombre)

@section('contenido')
    <div class="cabecera"><div><h1>Nuevo recibo · {{ $cliente->nombre }}</h1><div class="sub">Importes en {{ $moneda }}. Lo que no se impute a una factura queda a cuenta y baja igual el saldo.</div></div>
        <div class="acciones"><a class="btn secundario" href="{{ route('cuenta_corriente.show', $cliente->id) }}">Volver a la cuenta</a></div></div>
    @if($errors->has('recibo'))<div class="aviso error">{{ $errors->first('recibo') }}</div>@endif
    <form method="POST" action="{{ route('cuenta_corriente.recibos.store', $cliente->id) }}">@csrf
        <div class="tarjeta"><h3>Medios de pago</h3>
            <div class="filtros"><div><label>Fecha del recibo</label><input type="date" name="fecha" value="{{ old('fecha', now()->toDateString()) }}" required></div></div>
            <table><thead><tr><th>Medio</th><th class="num">Importe</th><th>Referencia (operación o cheque)</th></tr></thead><tbody>
            @for($i = 0; $i < 4; $i++)
                <tr><td><select name="pagos[{{ $i }}][medio]"><option value="">—</option>@foreach(['transferencia', 'cheque', 'efectivo', 'otro'] as $m)<option value="{{ $m }}" @selected(old("pagos.$i.medio", $i === 0 ? 'transferencia' : '') === $m)>{{ ucfirst($m) }}</option>@endforeach</select></td>
                    <td class="num"><input type="number" step="0.01" min="0" name="pagos[{{ $i }}][monto]" value="{{ old("pagos.$i.monto") }}"></td><td><input name="pagos[{{ $i }}][referencia]" maxlength="80" value="{{ old("pagos.$i.referencia") }}"></td></tr>
            @endfor
            </tbody></table>
            <div><label>Observaciones</label><input name="observaciones" maxlength="500" size="60" value="{{ old('observaciones') }}"></div>
        </div>
        <div class="tarjeta"><h3>Imputación a facturas</h3>
            <label><input type="checkbox" name="auto" value="1" @checked(old('auto', ! $abiertas->isEmpty()))> Imputar automáticamente a las facturas más antiguas hasta agotar el total (ignora los importes de abajo)</label>
            <div class="tabla-wrap" style="max-height:420px;overflow:auto"><table><thead><tr><th>Factura</th><th>Fecha</th><th>Vence</th><th>Detalle</th><th class="num">Saldo</th><th class="num">Imputar</th></tr></thead><tbody>
            @forelse($abiertas as $f)
                <tr><td>{{ $f->liq->numero }}</td><td>{{ $f->liq->fecha_comercial?->format('d/m/Y') }}</td><td>{{ $f->liq->vence_el?->format('d/m/Y') }}</td><td>{{ $f->liq->referencia ?: $f->liq->vuelo_numero }}</td>
                    <td class="num">{{ number_format($f->saldo, 2, ',', '.') }}</td><td class="num"><input type="number" step="0.01" min="0" max="{{ $f->saldo }}" name="imputar[{{ $f->liq->id }}]" value="{{ old("imputar.{$f->liq->id}") }}" style="width:110px"></td></tr>
            @empty
                <tr><td colspan="6">El cliente no tiene facturas aéreas abiertas: el recibo quedará a cuenta.</td></tr>
            @endforelse
            </tbody></table></div>
        </div>
        <button class="btn" type="submit">Emitir recibo</button>
    </form>
@endsection
