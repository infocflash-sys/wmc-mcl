{{-- Almacen: ficha de una liquidacion con sus cargos o lineas y las acciones de estado (emitir, cobrar, anular con motivo). --}}
@extends('layouts.app')
@php $u = auth()->user(); $c = $bodega ? 'bodega' : 'almacen'; $aprueba = $u->tienePermiso('almacen.liquidaciones.aprobar'); $anula = $u->tienePermiso('almacen.liquidaciones.anular'); @endphp
@section('titulo', 'Liquidación ' . $liq->numero)

@section('contenido')
    <div class="cabecera"><div><h1>Liquidación {{ $liq->numero }}</h1><div class="sub">{{ $liq->cliente->nombre }} · {{ $liq->estado->nombre }} · USD {{ number_format((float) $liq->total, 2, ',', '.') }}</div></div><a class="boton secundario" href="{{ route('almacen.liquidaciones.index', ['circuito' => $c]) }}">Volver</a></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($liq->motivo_anulacion)<div class="aviso error">Anulada: {{ $liq->motivo_anulacion }}</div>@endif
    <div class="tarjeta fila">
        @if($aprueba && $liq->estaEn('borrador'))<form method="POST" action="{{ route('almacen.liquidaciones.estado', [$c, $liq->id, 'emitir']) }}">@csrf<button class="boton">Emitir</button></form>@endif
        @if($aprueba && $bodega && $liq->estaEn('emitida'))<form method="POST" action="{{ route('almacen.liquidaciones.estado', [$c, $liq->id, 'cobrar']) }}">@csrf<button class="boton">Registrar cobro</button></form>@endif
        @if($anula && ! $liq->estaEn('anulada'))<form method="POST" action="{{ route('almacen.liquidaciones.estado', [$c, $liq->id, 'anular']) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo de anulación" required minlength="5"><button class="boton secundario">Anular</button></form>@endif
    </div>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>Concepto</th><th>Detalle</th><th>Total USD</th></tr></thead><tbody>
        @if($bodega)
            @foreach($liq->lineas as $l)<tr><td>{{ $l->descripcion ?? $l->nombre ?? '' }}</td><td>{{ $l->detalle ?? '' }}</td><td>{{ number_format((float) ($l->monto ?? $l->total ?? 0), 2, ',', '.') }}</td></tr>@endforeach
        @else
            @foreach($liq->cargos as $x)<tr class="{{ $x->estaEn('anulado') ? 'anulado' : '' }}"><td>{{ $x->nombre }}</td><td>{{ (float) $x->cantidad }} × {{ (float) $x->precio }}</td><td>{{ number_format((float) $x->total, 2, ',', '.') }}</td></tr>@endforeach
        @endif
    </tbody></table></div>
@endsection
