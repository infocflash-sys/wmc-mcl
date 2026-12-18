{{-- Ficha de un recibo: medios de pago, facturas que cancela, lo que quedó a cuenta y su anulación con motivo. --}}
@extends('layouts.app')
@section('titulo', 'Recibo ' . $recibo->numero)

@section('contenido')
    <div class="cabecera"><div><h1>Recibo {{ $recibo->numero }}</h1><div class="sub">{{ $recibo->cliente->nombre }} · {{ $recibo->fecha->format('d/m/Y') }} · {{ $recibo->estado->nombre }}</div></div>
        <div class="acciones"><a class="btn secundario" href="{{ route('cuenta_corriente.show', $recibo->cliente_id) }}">Cuenta corriente</a></div></div>
    @if($errors->has('recibo'))<div class="aviso error">{{ $errors->first('recibo') }}</div>@endif
    @if($recibo->motivo_anulacion)<div class="aviso error">Anulado: {{ $recibo->motivo_anulacion }}</div>@endif
    <div class="tarjeta fila"><div><b>Total</b><br>{{ number_format((float) $recibo->total, 2, ',', '.') }} {{ $moneda }}</div><div><b>Imputado a facturas</b><br>{{ number_format((float) $recibo->imputaciones->sum('monto'), 2, ',', '.') }}</div><div><b>A cuenta</b><br>{{ number_format($recibo->aCuenta(), 2, ',', '.') }}</div></div>
    <div class="tarjeta tabla-wrap"><h3>Medios de pago</h3><table><thead><tr><th>Medio</th><th>Referencia</th><th class="num">Importe</th></tr></thead><tbody>
        @foreach($recibo->pagos as $p)<tr><td>{{ ucfirst($p->medio) }}</td><td>{{ $p->referencia }}</td><td class="num">{{ number_format((float) $p->monto, 2, ',', '.') }}</td></tr>@endforeach
    </tbody></table></div>
    <div class="tarjeta tabla-wrap"><h3>Facturas que cancela</h3><table><thead><tr><th>Factura</th><th>Estado de la factura</th><th class="num">Imputado</th></tr></thead><tbody>
        @forelse($recibo->imputaciones as $i)<tr><td><a href="{{ route('aereo.liquidaciones.show', $i->liquidacion_id) }}">{{ $i->liquidacion->numero }}</a></td><td>{{ $i->liquidacion->estado->nombre }}</td><td class="num">{{ number_format((float) $i->monto, 2, ',', '.') }}</td></tr>
        @empty<tr><td colspan="3">Todo el recibo quedó a cuenta.</td></tr>@endforelse
    </tbody></table></div>
    @if($recibo->estaEn('vigente') && auth()->user()->tienePermiso('cuenta_corriente.recibos.anular'))
        <form method="POST" action="{{ route('cuenta_corriente.recibos.anular', $recibo->id) }}" class="tarjeta fila">@csrf<div><label>Motivo de anulación</label><input name="motivo" required minlength="5" size="50"></div><div><button class="btn secundario">Anular recibo</button></div></form>
    @endif
@endsection
