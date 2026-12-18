{{-- Carga aerea: ficha de una liquidacion con sus cargos, cobros, notas de credito y las acciones segun estado y permisos. --}}
@extends('layouts.app')
@php $u = auth()->user(); $puede = fn ($p) => $u->tienePermiso('aereo.liquidaciones.' . $p); @endphp
@section('titulo', 'Liquidación ' . ($liq->numero ?? '#' . $liq->id))

@section('contenido')
    <div class="cabecera"><div><h1>Liquidación {{ $liq->numero ?? 'borrador #' . $liq->id }}</h1>
        <div class="sub">{{ $liq->cliente->nombre }} · vuelo {{ $liq->vuelo_numero }} · {{ $liq->estado->nombre }} · total USD {{ number_format((float) $liq->total, 2, ',', '.') }} · saldo USD {{ number_format($saldo, 2, ',', '.') }}</div></div>
        <a class="boton secundario" href="{{ route('aereo.liquidaciones.index') }}">Volver</a></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($liq->motivo_anulacion)<div class="aviso error">Anulada: {{ $liq->motivo_anulacion }}@if($liq->reemplazos->isEmpty()) — todavía sin reemplazo.@else Reemplazada por {{ $liq->reemplazos->first()->numero ?? 'borrador #' . $liq->reemplazos->first()->id }}.@endif</div>@endif
    @if($liq->reemplazaA)<div class="aviso ok">Reemplaza a la liquidación anulada {{ $liq->reemplazaA->numero }}.</div>@endif
    <div class="tarjeta"><b>Emitida (fecha fija):</b> {{ $liq->emitida_en?->format('d/m/Y H:i') ?? 'sin emitir' }} · <b>Fecha comercial:</b> {{ $liq->fecha_comercial?->format('d/m/Y') }} · <b>Vence:</b> {{ $liq->vence_el?->format('d/m/Y') }}
        · subtotal {{ number_format((float) $liq->subtotal, 2, ',', '.') }} + impuesto {{ number_format((float) $liq->impuesto, 2, ',', '.') }} + ajuste {{ number_format((float) $liq->ajuste_monto, 2, ',', '.') }}</div>
    <div class="tarjeta fila">
        @if($puede('aprobar') && $liq->estaEn('borrador'))<form method="POST" action="{{ route('aereo.liquidaciones.accion', [$liq->id, 'emitir']) }}">@csrf<button class="boton">Emitir</button></form>@endif
        @if($puede('anular') && ! $liq->estaEn('anulada'))
            <form method="POST" action="{{ route('aereo.liquidaciones.accion', [$liq->id, 'anular']) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo de anulación" required minlength="5">
                <select name="destino"><option value="pendiente">Cargos vuelven a pendiente (se liquidan de nuevo)</option><option value="descartar">Descartar los cargos</option></select><button class="boton secundario">Anular</button></form>
        @endif
    </div>
    <div class="tarjeta tabla-wrap"><h2>Cargos ({{ $liq->cargos->count() }})</h2><table><thead><tr><th>Concepto</th><th>Cantidad</th><th>Tarifa</th><th>Monto USD</th><th>Estado</th></tr></thead><tbody>
        @foreach($liq->cargos as $c)<tr><td>{{ $c->nombre_cargo ?? $c->concepto?->nombre }}</td><td>{{ (float) $c->cantidad }}</td><td>{{ (float) $c->tarifa }}</td><td>{{ number_format((float) $c->monto, 2, ',', '.') }}</td><td>{{ $c->estado->nombre }}</td></tr>@endforeach
    </tbody></table></div>
    @if($liq->estaEn('emitida') || $liq->estaEn('cobrada'))
    <div class="tarjeta tabla-wrap"><h2>Cobros</h2><table><thead><tr><th>Fecha</th><th>Medio</th><th>Referencia</th><th>USD</th><th>Estado</th><th></th></tr></thead><tbody>
        @forelse($liq->cobros as $c)<tr class="{{ $c->estaEn('anulado') ? 'anulado' : '' }}"><td>{{ $c->fecha->format('d/m/Y') }}</td><td>{{ $c->medio }}</td><td>{{ $c->referencia }}</td><td>{{ number_format((float) $c->monto, 2, ',', '.') }}</td><td>{{ $c->estado->nombre }}</td>
            <td>@if($puede('cobrar') && $c->estaEn('vigente'))<form method="POST" action="{{ route('aereo.cobros.anular', $c->id) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo" required minlength="5" size="12"><button class="boton secundario">Anular</button></form>@endif</td></tr>
        @empty<tr><td colspan="6">Sin cobros.</td></tr>@endforelse
    </tbody></table>
        @if($puede('cobrar') && $liq->estaEn('emitida'))
            <form method="POST" action="{{ route('aereo.liquidaciones.accion', [$liq->id, 'cobrar']) }}" class="fila">@csrf<div><label>Monto</label><input type="number" step="0.01" name="monto" value="{{ $saldo }}" required></div>
                <div><label>Medio</label><select name="medio"><option>transferencia</option><option>cheque</option><option>efectivo</option><option>otro</option></select></div><div><label>Referencia</label><input name="referencia" maxlength="80"></div><div><button class="boton">Registrar cobro</button></div></form>
        @endif
    </div>
    <div class="tarjeta tabla-wrap"><h2>Notas de crédito</h2><table><thead><tr><th>Número</th><th>Fecha</th><th>USD</th><th>Motivo</th><th>Estado</th></tr></thead><tbody>
        @forelse($liq->notasCredito as $n)<tr><td>{{ $n->numero }}</td><td>{{ $n->fecha->format('d/m/Y') }}</td><td>{{ number_format((float) $n->monto, 2, ',', '.') }}</td><td>{{ $n->motivo }}</td><td>{{ $n->estado->nombre }}</td></tr>@empty<tr><td colspan="5">Sin notas de crédito.</td></tr>@endforelse
    </tbody></table>
        @if($puede('notas'))
            <form method="POST" action="{{ route('aereo.liquidaciones.accion', [$liq->id, 'nota']) }}" class="fila">@csrf<div><label>Monto</label><input type="number" step="0.01" name="monto" required></div><div><label>Motivo</label><input name="motivo" required minlength="5" size="40"></div><div><button class="boton secundario">Emitir nota de crédito</button></div></form>
        @endif
    </div>
    @endif
    @include('correcciones._enlace', ['entidad' => 'liquidacion_aerea', 'id' => $liq->id])
@endsection
