{{-- Transporte: ficha de una factura de proveedor con sus lineas y las acciones de estado (sin dudas, confirmar, anular con motivo). --}}
@extends('layouts.app')
@php $u = auth()->user(); $aprueba = $u->tienePermiso('transporte.facturas.aprobar'); $anula = $u->tienePermiso('transporte.facturas.anular'); @endphp
@section('titulo', 'Factura ' . $f->numero)

@section('contenido')
    <div class="cabecera"><div><h1>Factura {{ $f->numero }}</h1><div class="sub">{{ $f->proveedor?->nombre }} · {{ $f->estado->nombre }} · total USD {{ number_format((float) $f->total, 2, ',', '.') }} (suma de líneas {{ number_format((float) $f->suma_lineas, 2, ',', '.') }})</div></div><a class="boton secundario" href="{{ route('transporte.facturas.index') }}">Volver</a></div>
    @if(session('error'))<div class="aviso error">{{ session('error') }}</div>@endif
    @if(session('ok'))<div class="aviso ok">{{ session('ok') }}</div>@endif
    @if($f->duplicadaDe)<div class="aviso error">Repite el número de la factura <a href="{{ route('transporte.facturas.show', $f->duplicadaDe->id) }}">{{ $f->duplicadaDe->numero }}</a>.</div>@endif
    @if($f->motivo_anulacion)<div class="aviso error">Anulada: {{ $f->motivo_anulacion }}</div>@endif
    <div class="tarjeta fila">
        @if($aprueba && $f->estaEn('a_revisar'))<form method="POST" action="{{ route('transporte.facturas.estado', [$f->id, 'sin_dudas']) }}">@csrf<button class="boton">Marcar sin dudas</button></form>@endif
        @if($aprueba && $f->estaEn('sin_dudas'))<form method="POST" action="{{ route('transporte.facturas.estado', [$f->id, 'confirmar']) }}">@csrf<button class="boton">Confirmar</button></form>@endif
        @if($anula && ! $f->estaEn('anulada'))<form method="POST" action="{{ route('transporte.facturas.estado', [$f->id, 'anular']) }}" class="fila">@csrf<input name="motivo" placeholder="Motivo de anulación" required minlength="5"><button class="boton secundario">Anular</button></form>@endif
    </div>
    <div class="tarjeta tabla-wrap"><table><thead><tr><th>#</th><th>Tipo</th><th>Descripción</th><th>Cantidad</th><th>Tarifa</th><th>Monto USD</th></tr></thead><tbody>
        @foreach($f->lineas as $l)<tr><td>{{ $l->n }}</td><td>{{ $l->tipo }}</td><td>{{ $l->descripcion }}</td><td>{{ $l->cantidad !== null ? (float) $l->cantidad : '' }}</td><td>{{ $l->tarifa !== null ? (float) $l->tarifa : '' }}</td><td>{{ number_format((float) $l->monto, 2, ',', '.') }}</td></tr>@endforeach
    </tbody></table></div>
    @include('correcciones._enlace', ['entidad' => 'trp_factura', 'id' => $f->id])
@endsection
